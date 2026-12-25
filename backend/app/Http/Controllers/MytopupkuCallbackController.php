<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\OrderStatusUpdatedMail;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductPromotion;
use App\Events\BuyStatusUpdated;
use App\Events\RealtimeTransaction;
use App\Http\Controllers\Api\RestapiController;
use App\Services\NotificationService;
use App\Services\RefundService;

class MytopupkuCallbackController extends Controller
{
    /**
     * 🔔 Handle callback dari MYTOPUPKU
     *
     * Payload: { reference, status, message, serial_number }
     * Status: "Sukses", "Batal", "Sandbox - Sukses"
     */
    public function handle(Request $request)
    {
        $payload = $request->all();

        Log::info('📥 [MYTOPUPKU CALLBACK] Payload diterima', $payload);

        $reference    = $payload['reference'] ?? null;
        $status       = $payload['status'] ?? null;
        $message      = $payload['message'] ?? null;
        $serialNumber = $payload['serial_number'] ?? null;

        if (!$reference || !$status) {
            Log::error('[MYTOPUPKU CALLBACK] Payload tidak lengkap', $payload);
            return response()->json([
                'success' => false,
                'message' => 'Reference dan status wajib diisi'
            ], 400);
        }

        // Cari order berdasarkan order_id atau ref_id
        $order = Order::where('provider', 'mytopupku')
            ->where(function ($q) use ($reference) {
                $q->where('order_id', $reference)
                    ->orWhere('ref_id', $reference);
            })
            ->first();

        if (!$order) {
            Log::error("[MYTOPUPKU CALLBACK] Order tidak ditemukan: {$reference}");
            return response()->json([
                'success' => false,
                'message' => 'Order tidak ditemukan'
            ], 404);
        }

        // Map status dari MYTOPUPKU ke status internal
        $statusMap = [
            'sukses'           => 'Sukses',
            'batal'            => 'Gagal',
            'sandbox - sukses' => 'Sukses',
        ];

        $buyStatus = $statusMap[strtolower($status)] ?? ucfirst($status);

        // Jangan update jika sudah Sukses atau sudah Batal/Refunded
        if (in_array($order->buy_status, ['Sukses', 'Batal'])) {
            Log::info("[MYTOPUPKU CALLBACK] Order {$order->order_id} sudah {$order->buy_status}, skip.");
            return response()->json([
                'success' => true,
                'message' => "Order sudah {$order->buy_status}"
            ]);
        }

        // Update order
        $order->update([
            'buy_status'    => $buyStatus,
            'df_message'    => $message ?? $order->df_message,
            'serial_number' => $serialNumber ?? $order->serial_number,
        ]);

        Log::info("📝 [MYTOPUPKU CALLBACK] Order {$order->order_id} → {$buyStatus}");

        // === REFUND jika Gagal ===
        if ($buyStatus === 'Gagal' && strtolower($order->payment_method) === 'saldo') {
            try {
                app(RefundService::class)->refund(
                    $order,
                    'Refund MYTOPUPKU (callback provider)'
                );

                $order->update([
                    'buy_status' => 'Batal',
                ]);

                Log::info("💰 [MYTOPUPKU CALLBACK] Refund berhasil untuk {$order->order_id}");
            } catch (\Throwable $e) {
                Log::error("[MYTOPUPKU CALLBACK] Refund gagal: " . $e->getMessage());
            }
        }

        // === PENGURANGAN STOK PROMO ===
        if ($buyStatus === 'Sukses' && empty($order->stock_deducted)) {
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
                    Log::info('📉 [MYTOPUPKU] Stok promo dikurangi', [
                        'promo_id' => $promo->id,
                        'qty'      => $quantity
                    ]);
                }

                $order->update(['stock_deducted' => true]);
            } catch (\Throwable $e) {
                Log::error('[MYTOPUPKU CALLBACK] Gagal update stok: ' . $e->getMessage());
            }
        }

        // === Kirim callback ke REST API user ===
        try {
            app(RestapiController::class)->sendCallback($order);
        } catch (\Throwable $e) {
            Log::error("[MYTOPUPKU CALLBACK] Callback pusat gagal: " . $e->getMessage());
        }

        // === Event & Notifikasi ===
        event(new BuyStatusUpdated($order));
        event(new RealtimeTransaction($order));

        if ($buyStatus === 'Sukses' && $order->user && $order->user->email && config('mail.default')) {
            try {
                Mail::to($order->user->email)->send(new OrderStatusUpdatedMail($order));
            } catch (\Throwable $e) {
                Log::error("[MYTOPUPKU CALLBACK] Email gagal: " . $e->getMessage());
            }

            app(NotificationService::class)->orderSuccess($order);
        } elseif (in_array($buyStatus, ['Gagal', 'Batal'])) {
            app(NotificationService::class)->orderFailed($order);
        }

        return response()->json([
            'success' => true,
            'message' => "Order {$order->order_id} {$buyStatus} diproses"
        ]);
    }
}
