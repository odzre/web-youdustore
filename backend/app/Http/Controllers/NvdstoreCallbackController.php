<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\Order;
use App\Events\BuyStatusUpdated;
use App\Events\RealtimeTransaction;
use App\Http\Controllers\Api\RestapiController;
use App\Services\NotificationService;
use App\Services\RefundService;

class NvdstoreCallbackController extends Controller
{
    public function handle(Request $request)
    {
        /**
         * Sesuaikan field ini dengan dokumentasi NVDSTORE
         * Misalnya:
         *  - reference / ref_id
         *  - status (Sukses, Gagal, Proses)
         *  - message
         *  - serial_number
         */
        $validated = $request->validate([
            'reference'     => 'required|string',
            'status'        => 'required|string',
            'message'       => 'nullable|string',
            'serial_number' => 'nullable|string',
        ]);

        $ref     = $validated['reference'];
        $status  = $validated['status'];
        $message = $validated['message'] ?? null;
        $serial  = $validated['serial_number'] ?? null;

        // ========================================================
        // 1️⃣ CARI ORDER
        // ========================================================
        $order = Order::where('ref_id', $ref)
            ->orWhere('order_id', $ref)
            ->first();

        if (!$order) {
            Log::error("[NVDSTORE CALLBACK] Order tidak ditemukan: {$ref}");
            return response()->json([
                'status'  => false,
                'message' => 'Order not found'
            ], 404);
        }

        // ========================================================
        // 2️⃣ ANTI DUPLIKAT CALLBACK
        // ========================================================
        if (strtolower($order->buy_status) === strtolower($status)) {
            return response()->json([
                'status'  => true,
                'message' => 'Duplicate callback ignored'
            ]);
        }

        // ========================================================
        // 3️⃣ UPDATE ORDER
        // ========================================================
        $order->update([
            'buy_status'    => $status,
            'df_message'    => $message ?? $order->df_message,
            'serial_number' => $serial ?? $order->serial_number,
        ]);

        // ========================================================
        // 4️⃣ HANDLE REFUND JIKA SALDO + GAGAL
        // ========================================================
        if ($order->payment_method === 'saldo' && $status === 'Gagal') {

            app(RefundService::class)->refund(
                $order,
                'Refund NVDSTORE (callback gagal)'
            );
        }

        // ========================================================
        // 5️⃣ HANDLE STOCK + EVENT + CALLBACK PUSAT + WA
        // ========================================================
        $this->handleOrderPostUpdate($order, $status);

        return response()->json([
            'status'  => true,
            'message' => 'Order updated'
        ]);
    }

    // ==============================================================
    // POST UPDATE LOGIC (STOCK + EVENT + NOTIF)
    // ==============================================================
    private function handleOrderPostUpdate($order, $status)
    {
        // === STOCK DEDUCT
        if ($status === 'Sukses' && empty($order->stock_deducted)) {
            try {
                $quantity = $order->quantity ?? 1;

                $promo = \App\Models\ProductPromotion::query()
                    ->where('product_id', $order->product_id)
                    ->active()
                    ->first();

                if ($promo && $promo->hasStock($quantity)) {
                    $promo->increment('stock_usage', $quantity);
                } else {
                    $product = \App\Models\Product::find($order->product_id);
                    if ($product && $product->stock !== null) {
                        $product->increment('stock_usage', $quantity);
                    }
                }

                $order->update(['stock_deducted' => true]);
            } catch (\Throwable $e) {
                Log::error("[NVDSTORE] Gagal update stok: " . $e->getMessage());
            }
        }

        // === CALLBACK KE SISTEM PUSAT
        try {
            app(RestapiController::class)->sendCallback($order);
        } catch (\Throwable $e) {
            Log::error("[NVDSTORE] Callback pusat gagal: " . $e->getMessage());
        }

        // === EVENT REALTIME
        event(new BuyStatusUpdated($order));
        event(new RealtimeTransaction($order));


        $notif = app(NotificationService::class);

        if ($status === 'Sukses') {
            $notif->orderSuccess($order);
        } elseif ($status === 'Gagal') {
            $notif->orderFailed($order);
        }
    }
}
