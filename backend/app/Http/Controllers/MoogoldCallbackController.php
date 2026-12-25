<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\Order;
use App\Models\DigiflazzSellerOrder;
use App\Services\NotificationService;
use App\Http\Controllers\Api\RestapiController;
use App\Events\BuyStatusUpdated;
use App\Events\RealtimeTransaction;
use App\Services\RefundService;


class MoogoldCallbackController extends Controller
{
    public function handle(Request $request)
    {
        try {
            $data = $request->all();

            $partnerOrderId  = $data['partnerOrderId'] ?? $data['partner_order_id'] ?? null;
            $moogoldOrderId  = $data['order_id'] ?? null;
            $status          = strtolower($data['status'] ?? '');
            $message         = $data['message'] ?? ($data['msg'] ?? 'Callback diterima tanpa message');

            if (!$partnerOrderId) {
                return response()->json(['success' => false, 'message' => 'partnerOrderId tidak ada di payload'], 400);
            }

            $order = Order::where('order_id', $partnerOrderId)
                ->orWhere('ref_id', $partnerOrderId)
                ->first();

            $sellerOrder = DigiflazzSellerOrder::where('order_id', $partnerOrderId)
                ->orWhere('ref_id', $partnerOrderId)
                ->first();

            if (!$order && !$sellerOrder) {
                return response()->json(['success' => false, 'message' => "Order {$partnerOrderId} tidak ditemukan"], 404);
            }

            $statusInternal = match ($status) {
                'completed', 'success' => 'Sukses',
                'refunded', 'failed', 'incorrect-details', 'cancelled' => 'Gagal',
                'processing', 'pending' => 'Proses',
                default => ucfirst($status ?: 'Pending'),
            };

            // =============================
            // KHUSUS PEMBAYARAN SALDO
            // Jika gagal → ubah jadi Batal
            // =============================
            if ($order && $order->payment_method === 'saldo' && $statusInternal === 'Gagal') {
                $statusInternal = 'Batal'; // agar refund berjalan
            }

            // Anti double-refund
            if ($order && $order->payment_method === 'saldo' && $order->payment_status === 'FAILED') {
                return response()->json(['success' => true]);
            }

            // Update order utama
            if ($order) {
                $order->update([
                    'buy_status'    => $statusInternal,
                    'df_message'    => $message,
                    'ref_id'        => $moogoldOrderId ?? $order->ref_id,
                    'serial_number' => $data['account_details']['User ID']
                        ?? $data['account_details']['Username']
                        ?? $data['account_details']['player_id']
                        ?? $order->serial_number,
                ]);

                // REFUND jika Batal & bayar pakai saldo
                if ($statusInternal === 'Batal' && $order->payment_method === 'saldo') {
                    app(RefundService::class)->refund(
                        $order,
                        'Refund MooGold: provider gagal & pembayaran saldo'
                    );
                }
                event(new BuyStatusUpdated($order));
                event(new RealtimeTransaction($order));

                // Kirim callback pusat (API order)
                if ($order->source === 'api' && !empty($order->callback_url)) {
                    try {
                        app(RestapiController::class)->sendCallback($order);
                    } catch (\Throwable $e) {
                        Log::error("Callback pusat gagal: " . $e->getMessage());
                    }
                }
            }

            // Update Digiflazz Seller order
            if ($sellerOrder) {
                $sellerOrder->update([
                    'buy_status'    => $statusInternal,
                    'df_message'    => $message,
                    'ref_id'        => $moogoldOrderId ?? $sellerOrder->ref_id,
                    'serial_number' => $data['account_details']['User ID']
                        ?? $data['account_details']['Username']
                        ?? $data['account_details']['player_id']
                        ?? $sellerOrder->serial_number,
                ]);

                try {
                    app(\App\Http\Controllers\Api\DigiflazzSellerController::class)
                        ->sendCallbackToDigiflazzSeller($sellerOrder, null, new Request([
                            'hp' => $sellerOrder->target,
                            'pulsa_code' => $sellerOrder->code_product,
                        ]), $sellerOrder->price);
                } catch (\Throwable $e) {
                    Log::error("Gagal kirim callback ke Digiflazz Seller: " . $e->getMessage());
                }
            }

            // WA Notification
            $notify = app(NotificationService::class);

            if (in_array($statusInternal, ['Sukses', 'Success'])) {
                $notify->orderSuccess($order);
            } elseif (in_array($statusInternal, ['Gagal', 'Cancelled', 'Refunded'])) {
                $notify->orderFailed($order);
            }

            return response()->json([
                'success' => true,
                'message' => "Callback MooGold order diproses"
            ]);
        } catch (\Throwable $e) {
            Log::error("Callback MooGold Error: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Exception', 'error' => $e->getMessage()], 500);
        }
    }
}
