<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Cache;
use App\Mail\OrderStatusUpdatedMail;
use App\Models\Order;
use App\Models\Setting;
use App\Models\DigiflazzSellerOrder;
use App\Models\Product;
use App\Models\ProductPromotion;
use App\Events\BuyStatusUpdated;
use App\Events\RealtimeTransaction;
use App\Http\Controllers\Api\RestapiController;
use App\Services\NotificationService;
use App\Services\RefundService;

class VipResellerCallbackController extends Controller
{
    protected $fonnteToken;
    protected $vipResellerApiId;
    protected $vipResellerApiKey;

    public function __construct()
    {
        $settings = Setting::all()->pluck('value', 'key');

        $this->fonnteToken       = $settings['fonnte.token'] ?? null;
        $this->vipResellerApiId  = $settings['vipreseller.api_id'] ?? null;
        $this->vipResellerApiKey = $settings['vipreseller.api_key'] ?? null;
    }

    public function handle(Request $request)
    {
        $allowedIps = ['178.248.73.218'];
        $clientIp   = $request->ip();

        if (!in_array($clientIp, $allowedIps)) {
            Log::error("[VIP CALLBACK] IP tidak diizinkan: {$clientIp}");
            return response()->json(['success' => false, 'message' => 'IP tidak diizinkan'], 403);
        }

        $payload = $request->input('data') ?? [];

        $expectedSignature = md5($this->vipResellerApiId . $this->vipResellerApiKey);
        $receivedSignature = $request->header('X-Client-Signature');

        if (!$this->vipResellerApiId || !$this->vipResellerApiKey || $expectedSignature !== $receivedSignature) {
            Log::error("[VIP CALLBACK] Signature tidak valid");
            return response()->json(['success' => false, 'message' => 'Signature tidak valid'], 401);
        }

        $trxid   = $payload['trxid'] ?? null;
        $status  = strtolower($payload['status'] ?? '');
        $note    = $payload['note'] ?? null;
        $message = $payload['message'] ?? null;

        if (!$trxid) {
            return response()->json(['success' => false, 'message' => 'TRX ID tidak ditemukan'], 400);
        }

        $order = Order::where('provider', 'vipreseller')
            ->where(function ($q) use ($trxid) {
                $q->where('ref_id', $trxid)
                    ->orWhere('ref_id', 'LIKE', "%{$trxid}%");
            })
            ->first();

        $isDigiflazzOrder = false;

        if (!$order) {
            $order = DigiflazzSellerOrder::where('provider', 'vipreseller')
                ->where(function ($q) use ($trxid) {
                    $q->where('ref_id', $trxid)
                        ->orWhere('ref_id', 'LIKE', "%{$trxid}%");
                })
                ->first();

            if ($order) $isDigiflazzOrder = true;
        }

        if (!$order) {
            Log::error("[VIP CALLBACK] Order TRX {$trxid} tidak ditemukan");
            return response()->json(['success' => false, 'message' => 'Order tidak ditemukan'], 404);
        }

        $statusMap = [
            'success'    => 'Sukses',
            'error'      => 'Gagal',
            'failed'     => 'Gagal',
            'processing' => 'Proses',
            'waiting'    => 'Proses',
        ];

        $buyStatus = $statusMap[$status] ?? ucfirst($status);

        $cacheKey = "vip:progress:{$order->order_id}";
        $progress = Cache::get($cacheKey, []);
        $progress[$trxid] = $buyStatus;
        Cache::put($cacheKey, $progress, now()->addHours(3));

        $allTrx = array_filter(explode(',', $order->ref_id ?? ''));
        $totalTrx = count($allTrx);

        $suksesCount = count(array_filter($progress, fn($s) => $s === 'Sukses'));
        $gagalCount  = count(array_filter($progress, fn($s) => $s === 'Gagal'));

        $finalStatus = 'Proses';

        if ($gagalCount > 0) {
            $finalStatus = 'Gagal';
        } elseif ($suksesCount >= $totalTrx && $totalTrx > 0) {
            $finalStatus = 'Sukses';
        }

        if (strtolower($order->buy_status) !== strtolower($finalStatus)) {
            $order->update([
                'buy_status'    => $finalStatus,
                'df_message'    => $message ?? $order->df_message,
                'serial_number' => $note ?? $order->serial_number,
            ]);
        }

        if ($finalStatus === 'Proses') {
            return response()->json(['success' => true, 'message' => 'Sebagian masih diproses']);
        }

        if (
            $finalStatus === 'Gagal' &&
            !$isDigiflazzOrder &&
            $order->payment_method === 'saldo'
        ) {
            app(RefundService::class)->refund(
                $order,
                'Refund VipReseller (callback provider)'
            );

            $order->update([
                'buy_status' => 'Batal',
            ]);
        }

        // =================================================
        // PENGURANGAN STOK PROMO / PRODUK
        // =================================================
        if ($finalStatus === 'Sukses' && empty($order->stock_deducted)) {

            try {

                $quantity = $order->quantity ?? 1;

                $product = Product::where('code', $order->code_product)->first();

                $promo = null;

                if ($product) {
                    $promo = ProductPromotion::where('product_id', $product->id)
                        ->active()
                        ->first();
                }

                if ($promo && $promo->hasStock($quantity)) {

                    $promo->increment('stock_usage', $quantity);

                    Log::info('📉 [VIPRESELLER] Stok promo dikurangi', [
                        'promo_id' => $promo->id,
                        'qty' => $quantity
                    ]);
                } elseif ($product) {

                    Log::info('📦 [VIPRESELLER] Produk tanpa sistem stok promo', [
                        'product_id' => $product->id,
                        'qty' => $quantity
                    ]);
                }

                $order->update(['stock_deducted' => true]);
            } catch (\Throwable $e) {

                Log::error('[VIP CALLBACK] Gagal update stok', [
                    'error' => $e->getMessage(),
                    'ref_id' => $order->ref_id
                ]);
            }
        }

        try {
            app(RestapiController::class)->sendCallback($order);
        } catch (\Throwable $e) {
            Log::error("[VIP CALLBACK] Callback pusat gagal: " . $e->getMessage());
        }

        if (!$isDigiflazzOrder) {

            event(new BuyStatusUpdated($order));
            event(new RealtimeTransaction($order));

            if ($finalStatus === 'Sukses' && $order->user && $order->user->email && config('mail.default')) {

                try {
                    Mail::to($order->user->email)->send(new OrderStatusUpdatedMail($order));
                } catch (\Throwable $e) {
                    Log::error("[VIP CALLBACK] Email gagal: " . $e->getMessage());
                }

                app(NotificationService::class)->orderSuccess($order);
            } elseif ($finalStatus === 'Gagal') {

                app(NotificationService::class)->orderFailed($order);
            }
        }

        return response()->json([
            'success' => true,
            'message' => "Order {$order->order_id} {$finalStatus} diproses"
        ]);
    }
}
