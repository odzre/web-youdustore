<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\Order;
use App\Models\DigiflazzSellerOrder;
use App\Events\BuyStatusUpdated;
use App\Events\RealtimeTransaction;
use App\Http\Controllers\Api\RestapiController;
use App\Services\NotificationService;
use App\Services\RefundService;


class YigamesCallbackController extends Controller
{
    public function handle(Request $request)
    {
        $validated = $request->validate([
            'reference'     => 'required|string',
            'status'        => 'required|string|in:Sukses,Gagal,Proses',
            'message'       => 'nullable|string',
            'serial_number' => 'nullable|string',
        ]);

        $ref     = $validated['reference'];
        $status  = $validated['status'];
        $message = $validated['message'] ?? null;
        $serial  = $validated['serial_number'] ?? null;

        // ================================================================
        // 1. CARI ORDER NORMAL
        // ================================================================
        $order = Order::where('ref_id', $ref)
            ->orWhere('order_id', $ref)
            ->first();

        if ($order) {

            // Anti duplikat
            if (strtolower($order->buy_status) === strtolower($status)) {
                return response()->json(['status' => true, 'message' => 'Duplicate callback ignored']);
            }

            // Update order
            $order->update([
                'buy_status'    => $status,
                'df_message'    => $message ?? $order->df_message,
                'serial_number' => $serial ?? $order->serial_number,
            ]);

            if ($order->payment_method === 'saldo' && $status === 'Gagal') {

                // Ubah Gagal → Batal (aturan internal)
                $status = 'Batal';

                // Refund saldo aman (anti double refund sudah built-in)
                app(RefundService::class)->refund(
                    $order,
                    'Refund Yigames (callback gagal)'
                );
            }


            // Update seller jika order normal punya relasi reseller
            if (!empty($order->digiflazz_seller_order_id)) {
                $linkedSeller = DigiflazzSellerOrder::find($order->digiflazz_seller_order_id);
                if ($linkedSeller) {

                    $linkedSeller->update([
                        'buy_status'    => $status,
                        'df_message'    => $message ?? $linkedSeller->df_message,
                        'serial_number' => $serial ?? $linkedSeller->serial_number,
                    ]);

                    // Kirim balikan ke Digiflazz Seller
                    try {
                        app(\App\Http\Controllers\Api\DigiflazzSellerController::class)
                            ->sendCallbackToDigiflazzSeller(
                                $linkedSeller,
                                (object)[
                                    'title' => $linkedSeller->product,
                                    'code'  => $linkedSeller->code_product,
                                ],
                                new Request([
                                    'hp'         => $linkedSeller->target,
                                    'pulsa_code' => $linkedSeller->code_product,
                                    'ref_id'     => $linkedSeller->reference_number,
                                ]),
                                $linkedSeller->price
                            );
                    } catch (\Throwable $e) {
                        Log::error("[YIGAMES] Gagal kirim callback seller: " . $e->getMessage());
                    }
                }
            }

            // Fitur order normal (stok, event, callback central, WA notif)
            $this->handleOrderPostUpdate($order, $status);

            return response()->json(['status' => true, 'message' => 'Order updated']);
        }

        // ================================================================
        // 2. CARI ORDER RESELLER (Digiflazz Seller Order)
        // ================================================================
        $sellerOrder = DigiflazzSellerOrder::where('ref_id', $ref)
            ->orWhere('order_id', $ref)
            ->orWhere('reference_number', $ref)
            ->first();

        if (!$sellerOrder) {
            Log::error("[YIGAMES CALLBACK] Order tidak ditemukan: {$ref}");
            return response()->json(['status' => false, 'message' => 'Order not found'], 404);
        }

        // Anti duplikat
        if (strtolower($sellerOrder->buy_status) === strtolower($status)) {
            return response()->json(['status' => true, 'message' => 'Duplicate callback ignored']);
        }

        // Update reseller
        $sellerOrder->update([
            'buy_status'    => $status,
            'df_message'    => $message ?? $sellerOrder->df_message,
            'serial_number' => $serial ?? $sellerOrder->serial_number,
        ]);

        // Kirim callback balik ke Digiflazz Seller
        try {
            app(\App\Http\Controllers\Api\DigiflazzSellerController::class)
                ->sendCallbackToDigiflazzSeller(
                    $sellerOrder,
                    (object)[
                        'title' => $sellerOrder->product,
                        'code'  => $sellerOrder->code_product,
                    ],
                    new Request([
                        'hp'         => $sellerOrder->target,
                        'pulsa_code' => $sellerOrder->code_product,
                        'ref_id'     => $sellerOrder->reference_number,
                    ]),
                    $sellerOrder->price
                );
        } catch (\Throwable $e) {
            Log::error("[YIGAMES] Gagal kirim callback seller: " . $e->getMessage());
        }


        return response()->json(['status' => true, 'message' => 'Reseller order updated']);
    }

    // ====================================================================
    //  FUNGSI ORDER NORMAL (tidak diubah)
    // ====================================================================
    private function handleOrderPostUpdate($order, $status)
    {
        // STOCK
        if ($status === 'Sukses' && empty($order->stock_deducted)) {
            try {
                $quantity = $order->quantity ?? 1;

                $promo = \App\Models\ProductPromotion::query()
                    ->where(function ($q) use ($order) {
                        if ($order->product_id) {
                            $q->where('product_id', $order->product_id);
                        } else {
                            $q->whereHas('product', function ($query) use ($order) {
                                $query->where('title', $order->product);
                            });
                        }
                    })
                    ->active()
                    ->first();

                if ($promo && $promo->hasStock($quantity)) {
                    $promo->increment('stock_usage', $quantity);
                } else {
                    $product = $order->product_id ? \App\Models\Product::find($order->product_id) : null;

                    if ($product && $product->stock !== null) {
                        $product->increment('stock_usage', $quantity);
                    }
                }

                $order->update(['stock_deducted' => true]);
            } catch (\Throwable $e) {
                Log::error("[YIGAMES] Gagal update stok: " . $e->getMessage());
            }
        }

        // CALLBACK PUSAT
        try {
            app(RestapiController::class)->sendCallback($order);
        } catch (\Throwable $e) {
            Log::error("[YIGAMES] Callback pusat gagal: " . $e->getMessage());
        }

        // EVENT
        event(new BuyStatusUpdated($order));
        event(new RealtimeTransaction($order));

        // WA NOTIF
        $notif = app(NotificationService::class);
        if ($status === 'Sukses') {
            $notif->orderSuccess($order);
        } elseif ($status === 'Gagal') {
            $notif->orderFailed($order);
        }
    }
}
