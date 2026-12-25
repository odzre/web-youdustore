<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\Order;
use App\Models\DigiflazzSellerOrder;
use App\Events\BuyStatusUpdated;
use App\Events\RealtimeTransaction;
use App\Services\NotificationService;
use App\Services\RefundService;

class TokofransCallbackController extends Controller
{
    public function callback(Request $request)
    {
        return $this->process($request);
    }

    private function process(Request $request)
    {
        $payload = $request->json()->all() ?: $request->all();
        $data    = $payload['data'] ?? [];

        $invoiceId = $data['invoiceId'] ?? null;
        $partnerId = $data['partnerid'] ?? null;
        $statusRaw = strtolower($data['status'] ?? '');
        $sn        = $data['sn'] ?? null;

        if (!$invoiceId && !$partnerId) {
            Log::error('[TOKOFRANS CALLBACK] Invalid payload', $payload);
            return response()->json(['success' => false], 400);
        }

        // ======================================================
        // 1. ORDER NORMAL
        // ======================================================
        $order = Order::where('order_id', $partnerId)
            ->orWhere('ref_id', $invoiceId)
            ->first();

        $buyStatus = match ($statusRaw) {
            'success' => 'Sukses',
            'pending', 'processing' => 'Proses',
            'refund', 'cancel' => 'Batal',
            default => 'Gagal',
        };

        if ($order) {

            // anti duplicate
            if (
                strtolower($order->buy_status) === strtolower($buyStatus)
                && $order->serial_number === $sn
            ) {
                return response()->json(['success' => true, 'message' => 'DUPLICATE']);
            }

            $order->update([
                'buy_status'    => $buyStatus,
                'serial_number' => $sn ?? $order->serial_number,
                'ref_id'        => $invoiceId ?? $order->ref_id,
            ]);

            // refund saldo
            if (in_array($buyStatus, ['Gagal', 'Batal']) && $order->payment_method === 'saldo') {
                app(RefundService::class)->refund($order, 'Refund Tokofrans');
            }

            // notif WA
            if ($buyStatus === 'Sukses') {
                app(NotificationService::class)->orderSuccess($order);
            } elseif ($buyStatus === 'Gagal') {
                app(NotificationService::class)->orderFailed($order);
            }

            // ==================================================
            // UPDATE DIGIFLAZZ SELLER (JIKA ADA)
            // ==================================================
            if (!empty($order->digiflazz_seller_order_id)) {

                $seller = DigiflazzSellerOrder::find($order->digiflazz_seller_order_id);

                if ($seller) {
                    $seller->update([
                        'buy_status'    => $buyStatus,
                        'serial_number' => $sn ?? $seller->serial_number,
                    ]);

                    // 🔥 CALLBACK BALIK KE DIGIFLAZZ
                    try {
                        app(\App\Http\Controllers\Api\DigiflazzSellerController::class)
                            ->sendCallbackToDigiflazzSeller(
                                $seller,
                                (object)[
                                    'title' => $seller->product,
                                    'code'  => $seller->code_product,
                                ],
                                new Request([
                                    'hp'         => $seller->target,
                                    'pulsa_code' => $seller->code_product,
                                    'ref_id'     => $seller->reference_number,
                                ]),
                                $seller->price
                            );
                    } catch (\Throwable $e) {
                        Log::error('[TOKOFRANS] Gagal callback Digiflazz: ' . $e->getMessage());
                    }
                }
            }

            event(new BuyStatusUpdated($order));
            event(new RealtimeTransaction($order));

            return response()->json(['success' => true]);
        }

        // ======================================================
        // 2. DIGIFLAZZ SELLER ORDER SAJA
        // ======================================================
        $sellerOrder = DigiflazzSellerOrder::where('order_id', $partnerId)
            ->orWhere('ref_id', $invoiceId)
            ->orWhere('reference_number', $partnerId)
            ->first();

        if (!$sellerOrder) {
            Log::error('[TOKOFRANS CALLBACK] Order tidak ditemukan', $data);
            return response()->json(['success' => false], 404);
        }

        if (strtolower($sellerOrder->buy_status) === strtolower($buyStatus)) {
            return response()->json(['success' => true, 'message' => 'DUPLICATE']);
        }

        $sellerOrder->update([
            'buy_status'    => $buyStatus,
            'serial_number' => $sn ?? $sellerOrder->serial_number,
        ]);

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
            Log::error('[TOKOFRANS] Gagal callback Digiflazz: ' . $e->getMessage());
        }

        return response()->json(['success' => true]);
    }
}
