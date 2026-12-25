<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\OrderStatusUpdatedMail;
use App\Models\Order;
use App\Models\Setting;
use App\Models\SaldoLog;
use App\Events\BuyStatusUpdated;
use App\Events\RealtimeTransaction;
use App\Http\Controllers\Api\RestapiController;
use App\Services\NotificationService;
use App\Services\RefundService;

class DigiflazzWebhookController extends Controller
{
    private $secret;

    public function __construct()
    {
        $settings = Setting::all()->pluck('value', 'key');
        $this->secret = $settings['digi.secret'] ?? null;
    }

    public function handleWebhook(Request $request)
    {
        // === LOG REQUEST MASUK ===
        Log::info('Digiflazz Webhook Incoming', [
            'ip'         => $request->ip(),
            'event'      => $request->header('X-Digiflazz-Event'),
            'user_agent' => $request->header('User-Agent'),
            'payload'    => json_decode($request->getContent(), true),
        ]);

        // === PING (ASLI, TIDAK DIUBAH) ===
        if ($request->isMethod('POST') && empty($request->getContent())) {
            Log::info('Digiflazz Ping Received');
            return response()->json(['status' => 'success', 'message' => 'Ping received']);
        }

        $payload   = $request->getContent();
        $signature = $request->header('X-Hub-Signature');

        if (!$signature) {
            Log::warning('Digiflazz Missing Signature');
            return response()->json(['status' => 'error', 'message' => 'Missing signature'], 400);
        }

        $expectedSignature = 'sha1=' . hash_hmac('sha1', $payload, $this->secret);

        if (!hash_equals($expectedSignature, $signature)) {
            Log::warning('Digiflazz Invalid Signature', [
                'expected' => $expectedSignature,
                'received' => $signature,
            ]);

            return response()->json(['status' => 'error', 'message' => 'Invalid signature'], 401);
        }

        $data = json_decode($payload, true);

        if (!isset($data['data']['status'], $data['data']['ref_id'])) {
            Log::error('Digiflazz Invalid Payload Structure', [
                'payload' => $data,
            ]);

            return response()->json(['status' => 'error', 'message' => 'Invalid payload structure'], 400);
        }

        $event = $request->header('X-Digiflazz-Event') ?? 'update';

        Log::info('Digiflazz Event Detected', [
            'event'  => $event,
            'ref_id' => $data['data']['ref_id'],
            'status' => $data['data']['status'],
        ]);

        return match ($event) {
            'update' => $this->handleUpdateEvent($data),
            'create' => $this->handleCreateEvent($data),
            default  => $this->handleUpdateEvent($data),
        };
    }

    private function handleCreateEvent(array $data)
    {
        Log::info('Digiflazz Create Event', [
            'ref_id' => $data['data']['ref_id'] ?? null,
            'status' => $data['data']['status'] ?? null,
        ]);

        return response()->json(['status' => 'success', 'message' => 'Create event received']);
    }

    private function handleUpdateEvent(array $data)
    {
        $status = $data['data']['status'];
        $ref_id = $data['data']['ref_id'];

        $order = Order::where('ref_id', $ref_id)->first();

        if (!$order) {
            Log::error('Digiflazz Order Not Found', [
                'ref_id' => $ref_id,
            ]);

            return response()->json(['status' => 'error', 'message' => 'Order not found'], 404);
        }

        Log::info('Digiflazz Order Found', [
            'order_id' => $order->id,
            'ref_id'   => $ref_id,
            'status'   => $status,
        ]);

        // ===============================
        // AMBIL MESSAGE DARI DIGIFLAZZ
        // ===============================
        $dfMessage = $data['data']['message'] ?? '';

        // ===============================
        // DATA UPDATE (DEFAULT)
        // ===============================
        $updateData = [
            'df_message' => $dfMessage,
        ];

        // ===============================
        // STATUS MAPPING (TIDAK OVERWRITE)
        // ===============================
        match ($status) {
            'Pending' => $updateData['buy_status'] = 'Pending',

            'Sukses' => [
                $updateData['buy_status'] = 'Sukses',
                $updateData['serial_number'] = $data['data']['sn'] ?? null,
            ],

            'Gagal' => $updateData['buy_status'] = 'Gagal',

            default => [
                $updateData['buy_status'] = 'Unknown',
                $updateData['df_message'] = $dfMessage ?? 'Status tidak dikenali',
            ],
        };

        Log::info('Digiflazz Order Status Update', [
            'order_id'   => $order->id,
            'old_status' => $order->buy_status,
            'new_status' => $updateData['buy_status'] ?? null,
            'df_message' => $updateData['df_message'] ?? null,
        ]);

        // ===============================
        // UPDATE ORDER
        // ===============================
        $order->update($updateData);


        // ===============================
        // PENGURANGAN STOK PRODUK / PROMO
        // ===============================
        if ($status === 'Sukses' && empty($order->stock_deducted)) {

            try {

                $quantity = $order->quantity ?? 1;

                $product = \App\Models\Product::where('code', $order->code_product)->first();

                $promo = null;

                if ($product) {
                    $promo = \App\Models\ProductPromotion::where('product_id', $product->id)
                        ->active()
                        ->first();
                }

                if ($promo && $promo->hasStock($quantity)) {

                    $promo->increment('stock_usage', $quantity);

                    Log::info('📉 [DIGIFLAZZ] Stok promo dikurangi', [
                        'promo_id' => $promo->id,
                        'qty' => $quantity
                    ]);
                } elseif ($product) {

                    Log::info('📦 [DIGIFLAZZ] Produk tanpa sistem stok promo', [
                        'product_id' => $product->id,
                        'qty' => $quantity
                    ]);
                }

                $order->update([
                    'stock_deducted' => true
                ]);
            } catch (\Throwable $e) {

                Log::error('[DIGIFLAZZ] Gagal update stok', [
                    'error' => $e->getMessage(),
                    'ref_id' => $order->ref_id
                ]);
            }
        }
        // ===============================
        // REFUND (ASLI, TIDAK DIUBAH)
        if ($status === 'Gagal') {

            $order->update([
                'buy_status' => 'Gagal',
            ]);

            // 🔥 RULE EMAS
            if ($order->payment_method === 'saldo') {
                app(\App\Services\RefundService::class)->refund(
                    $order,
                    'Refund otomatis: provider gagal'
                );
            }
        }

        // ===============================
        // CALLBACK API (ASLI)
        // ===============================
        try {
            app(RestapiController::class)->sendCallback($order);
            Log::info('Digiflazz Callback Sent', [
                'order_id' => $order->id,
                'ref_id'   => $order->ref_id,
            ]);
        } catch (\Throwable $e) {
            Log::error('Gagal kirim callback Digiflazz', [
                'error' => $e->getMessage(),
            ]);
        }

        event(new BuyStatusUpdated($order));
        event(new RealtimeTransaction($order));

        // ===============================
        // EMAIL (ASLI)
        // ===============================
        if ($status === 'Sukses' && $order->user && $order->user->email) {
            try {
                Mail::to($order->user->email)
                    ->send(new OrderStatusUpdatedMail($order));
            } catch (\Exception $e) {
                Log::error('Gagal kirim email sukses', [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // ===============================
        // NOTIFICATION (ASLI)
        // ===============================
        $notify = app(NotificationService::class);

        if ($status === 'Sukses') {
            $notify->orderSuccess($order);
        } elseif ($status === 'Gagal') {

            Log::warning('🔔 Trigger ADMIN NOTIFICATION (ORDER GAGAL)', [
                'order_id'   => $order->order_id,
                'ref_id'     => $order->ref_id,
                'buy_status' => $order->buy_status,
                'message'    => $order->df_message,
            ]);
            $notify->orderFailed($order);              // buyer
            $notify->notifyAdminOrderFailed($order);   // admin
        } elseif ($status === 'Pending') {
            $notify->paymentWaiting($order);
        }

        return response()->json(['status' => 'success', 'message' => 'Order updated']);
    }
}
