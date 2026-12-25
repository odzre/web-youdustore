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

class TokovoucherCallbackController extends Controller
{
    private array $allowedIps = ['188.166.243.56'];

    public function handle(Request $request)
    {
        try {
            $ip = $request->ip();
            if (!in_array($ip, $this->allowedIps)) {
                Log::warning("❌ [TOKOVOUCHER] Callback ditolak, IP tidak diizinkan: {$ip}");
                return response()->json(['message' => 'Forbidden IP'], 403);
            }

            // ✅ Baca payload JSON / FormData
            $data = $request->json()->all();
            if (empty($data)) {
                $data = $request->all();
            }

            Log::info('📩 [TOKOVOUCHER] Callback diterima', $data);

            $settings   = Setting::pluck('value', 'key');
            $memberCode = $settings['tokovoucher.member_code'] ?? null;
            $secretKey  = $settings['tokovoucher.secret_key'] ?? null;

            if (!$memberCode || !$secretKey) {
                Log::error('❌ [TOKOVOUCHER] Konfigurasi member_code atau secret_key belum diatur.');
                return response()->json(['message' => 'Config missing'], 500);
            }

            // ✅ Tangani variasi key untuk ref_id
            $refId = $data['ref_id'] ?? $data['RefID'] ?? $data['RefId'] ?? null;
            if (!$refId) {
                Log::error('❌ [TOKOVOUCHER] ref_id tidak ditemukan di payload', ['payload' => $data]);
                return response()->json(['message' => 'ref_id missing'], 422);
            }

            // ✅ Validasi Signature
            $headerSig   = $request->header('X-TokoVoucher-Authorization');
            $expectedSig = md5("{$memberCode}:{$secretKey}:{$refId}");

            if ($headerSig !== $expectedSig) {
                Log::error("❌ [TOKOVOUCHER] Signature tidak valid", [
                    'expected' => $expectedSig,
                    'got'      => $headerSig,
                ]);
                return response()->json(['message' => 'Invalid signature'], 403);
            }

            // ✅ Cari order berdasarkan order_id
            $order = Order::where('ref_id', $refId)
                ->orWhere('order_id', $refId)
                ->first();
            if (!$order) {
                Log::error("❌ [TOKOVOUCHER] Order tidak ditemukan untuk ref_id={$refId}");
                return response()->json(['message' => 'Order not found'], 404);
            }

            $status = strtolower($data['status'] ?? 'unknown');
            $mappedStatus = match ($status) {
                'sukses'  => 'Sukses',
                'pending' => 'Proses',
                'gagal'   => 'Gagal',
                default   => 'Unknown',
            };

            $order->update([
                'buy_status'    => $mappedStatus,
                'ref_id'        => $data['trx_id'] ?? $order->ref_id,
                'serial_number' => $data['sn'] ?? $order->serial_number,
                'df_message'    => $data['message'] ?? $order->df_message,
            ]);

            Log::info("✅ [TOKOVOUCHER] Order {$order->order_id} diperbarui ke status {$mappedStatus}");

            /**
             * ============================================================
             * 📌 PENGURANGAN STOK PROMO / PRODUK (Tambahan Tokovoucher)
             * ============================================================
             */
            try {
                if ($mappedStatus === 'Sukses' && empty($order->stock_deducted)) {

                    $quantity = $order->quantity ?? 1;

                    // CARI PROMO TERKAIT PRODUK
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
                        Log::info("📉 [TOKOVOUCHER] Stok promo dikurangi: promo_id={$promo->id} qty={$quantity}");
                    } else {
                        // fallback → stok produk normal
                        $product = $order->product_id ? \App\Models\Product::find($order->product_id) : null;

                        if ($product && $product->stock !== null) {
                            $product->increment('stock_usage', $quantity);
                            Log::info("📉 [TOKOVOUCHER] Stok produk dikurangi: product_id={$product->id} qty={$quantity}");
                        } else {
                            Log::warning("[TOKOVOUCHER] Tidak ada promo atau produk dengan stok terdefinisi untuk order {$order->order_id}");
                        }
                    }

                    // tandai bahwa stok sudah dikurangi agar anti-double
                    $order->update(['stock_deducted' => true]);
                }
            } catch (\Throwable $e) {
                Log::error("[TOKOVOUCHER] ❌ Gagal update stok: " . $e->getMessage(), ['ref' => $order->ref_id]);
            }




            if ($mappedStatus === 'Gagal' && $order->payment_method === 'saldo') {

                // Ubah status internal ke Batal (aturan internal)
                $order->update([
                    'buy_status' => 'Batal',
                ]);

                // Refund pakai service (anti double)
                app(\App\Services\RefundService::class)->refund(
                    $order,
                    'Refund Tokovoucher (callback provider)'
                );
            }

            // Kirim event realtime
            event(new BuyStatusUpdated($order));
            event(new RealtimeTransaction($order));

            // Callback ke REST API
            try {
                app(RestapiController::class)->sendCallback($order);
                Log::info("📤 [TOKOVOUCHER] Callback dikirim ke REST API untuk {$order->order_id}");
            } catch (\Throwable $e) {
                Log::error("❌ [TOKOVOUCHER] Gagal kirim callback: " . $e->getMessage());
            }

            // Kirim notifikasi & email jika sukses
            $notify = app(NotificationService::class);
            if ($mappedStatus === 'Sukses') {
                $notify->orderSuccess($order);
                if ($order->user && $order->user->email) {
                    try {
                        Mail::to($order->user->email)->send(new OrderStatusUpdatedMail($order));
                        Log::info("📧 Email sukses dikirim ke {$order->user->email}");
                    } catch (\Throwable $e) {
                        Log::error("❌ Gagal kirim email: " . $e->getMessage());
                    }
                }
            } elseif ($mappedStatus === 'Gagal') {
                $notify->orderFailed($order);
            } elseif ($mappedStatus === 'Proses') {
                $notify->paymentWaiting($order);
            }

            return response()->json(['message' => 'OK'], 200);
        } catch (\Throwable $e) {
            Log::error('💥 [TOKOVOUCHER] Webhook error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json(['message' => 'Error processing webhook'], 500);
        }
    }
}
