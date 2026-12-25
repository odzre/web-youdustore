<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\Order;
use App\Models\DigiflazzSellerOrder;
use App\Models\Setting;
use App\Services\NotificationService;
use App\Http\Controllers\Api\RestapiController;
use App\Events\BuyStatusUpdated;
use App\Events\RealtimeTransaction;
use App\Services\RefundService;


class BostGameCallbackController extends Controller
{
    public function handle(Request $request)
    {
        try {
            $ipAddress = $request->ip();
            $allowedIp = '152.42.252.102';

            if ($ipAddress !== $allowedIp) {
                return response()->json(['status' => false, 'message' => 'IP_NOT_ALLOWED'], 403);
            }

            $settings = Setting::pluck('value', 'key')->toArray();
            $apiKey = $settings['bostgame.api_key'] ?? env('BOSTGAME_API_KEY');

            if (!$apiKey) {
                Log::error('BostGame API Key belum diatur.');
                return response()->json(['status' => false, 'message' => 'API Key not configured'], 500);
            }

            $payload = $request->except(['x-signature', 'client_info']);
            $signatureHeader = $request->header('x-signature');
            $computedSignature = hash_hmac('sha256', json_encode($payload), $apiKey);

            if ($signatureHeader !== $computedSignature) {
                Log::error("Invalid signature callback dari BostGame");
                return response()->json(['status' => false, 'message' => 'Invalid signature'], 401);
            }

            $data = $request->all();
            $invoiceNumber = $data['invoice_number'] ?? null;
            $trxId         = $data['trx_id'] ?? null;
            $status        = strtoupper($data['status'] ?? 'PENDING');
            $message       = $data['response_note'] ?? null;

            if (!$invoiceNumber && !$trxId) {
                return response()->json(['status' => false, 'message' => 'Invalid data: missing id'], 400);
            }

            $order = Order::where('ref_id', $trxId)
                ->orWhere('serial_number', $invoiceNumber)
                ->orWhere('order_id', $trxId)
                ->first();

            $sellerOrder = DigiflazzSellerOrder::where('ref_id', $trxId)
                ->orWhere('serial_number', $invoiceNumber)
                ->orWhere('order_id', $trxId)
                ->first();

            if (!$order && !$sellerOrder) {
                return response()->json(['status' => false, 'message' => 'Order not found'], 404);
            }

            // Map status
            $statusInternal = match ($status) {
                'SUCCESS'                    => 'Sukses',
                'FAILED', 'REFUNDED'         => 'Gagal',
                'PENDING', 'PAID'            => 'Proses',
                'PARTIAL_SUCCESS'            => 'Proses',
                'CANCELLED', 'CANCELED'      => 'Batal',
                default                      => 'Pending',
            };

            // === Update Utama ===
            if ($order && $order->buy_status !== $statusInternal) {
                $order->update([
                    'buy_status'    => $statusInternal,
                    'df_message'    => $message ?? $order->df_message,
                    'serial_number' => $invoiceNumber,
                    'ref_id'        => $trxId ?? $order->ref_id,
                ]);

                if (
                    in_array($statusInternal, ['Gagal', 'Batal'])
                    && $order->payment_method === 'saldo'
                ) {
                    // Ganti status jadi Batal (bukan Gagal)
                    $order->update(['buy_status' => 'Batal']);

                    app(RefundService::class)->refund(
                        $order,
                        'Refund BostGame (callback provider)'
                    );
                }


                event(new BuyStatusUpdated($order));
                event(new RealtimeTransaction($order));

                // Hanya callback pusat — error only
                try {
                    app(RestapiController::class)->sendCallback($order);
                } catch (\Throwable $e) {
                    Log::error("Callback pusat BostGame gagal: " . $e->getMessage());
                }

                // WA notif
                try {
                    $notify = app(NotificationService::class);
                    if ($statusInternal === 'Sukses') {
                        $notify->orderSuccess($order);
                    } elseif ($statusInternal === 'Gagal') {
                        $notify->orderFailed($order);
                    }
                } catch (\Throwable $e) {
                    Log::error("Notif WA BostGame gagal: " . $e->getMessage());
                }
            }

            // === Update Seller Order ===
            if ($sellerOrder && $sellerOrder->buy_status !== $statusInternal) {
                $sellerOrder->update([
                    'buy_status'    => $statusInternal,
                    'df_message'    => $message ?? $sellerOrder->df_message,
                    'serial_number' => $invoiceNumber,
                    'ref_id'        => $trxId ?? $sellerOrder->ref_id,
                ]);

                try {
                    app(\App\Http\Controllers\Api\DigiflazzSellerController::class)
                        ->sendCallbackToDigiflazzSeller(
                            $sellerOrder,
                            (object)['title' => $sellerOrder->product, 'code' => $sellerOrder->code_product],
                            new \Illuminate\Http\Request([
                                'hp' => $sellerOrder->target,
                                'pulsa_code' => $sellerOrder->code_product,
                                'ref_id' => $sellerOrder->reference_number,
                            ]),
                            $sellerOrder->price
                        );
                } catch (\Throwable $e) {
                    Log::error("Callback ke Digiflazz Seller gagal: " . $e->getMessage());
                }
            }

            return response()->json(['status' => true, 'message' => 'Callback processed successfully']);
        } catch (\Throwable $e) {
            Log::error("Error BostGame callback: " . $e->getMessage());
            return response()->json(['status' => false, 'message' => 'Exception'], 500);
        }
    }
}
