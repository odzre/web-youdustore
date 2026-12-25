<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\Order;
use App\Models\DigiflazzSellerOrder;
use App\Services\NotificationService;
use App\Services\RefundService;
use App\Services\GamezoneService;
use App\Http\Controllers\Api\RestapiController;
use App\Events\BuyStatusUpdated;
use App\Events\RealtimeTransaction;

/**
 * GamezoneCallbackController
 *
 * Gamezone mengirim callback dengan struktur:
 * {
 *   "status": "Success",
 *   "data": {
 *     "invoiceId":   "ORDER1781003...",         ← ID order Gamezone
 *     "partnerid":   "ODZTRX090626...",         ← order_id KITA (partner_id yang kita kirim)
 *     "inputs":      "232652891|9216",
 *     "productName": "Mobile Legend ...",
 *     "productItem": "5 Diamonds ...",
 *     "amount":      "1416",
 *     "status":      "success|refund|pending",  ← status di dalam data
 *     "sn":          "XXXX",
 *     "voucher":     "",
 *     "tanggal":     "2026-06-09 18:08:34"
 *   }
 * }
 */
class GamezoneCallbackController extends Controller
{
    // =========================================================
    //  📬 CALLBACK dari Gamezone (webhook realtime)
    // =========================================================

    public function handle(Request $request)
    {
        $raw     = $request->all();
        $rawJson = json_encode($raw);
        Log::info('📬 [GAMEZONE] Callback diterima', $raw);

        // ── Ekstrak data dari wrapper "data" ──────────────────
        // Gamezone mengirim semua field di dalam $request->data
        $data = $request->input('data', []);

        // Jika data kosong tapi ada field langsung di root, coba ambil dari root
        if (empty($data)) {
            $data = $raw;
        }

        $gamezonOrderId = $data['invoiceId']  ?? null;   // ID order dari Gamezone
        $partnerId      = $data['partnerid']  ?? null;   // order_id KITA
        $statusRaw      = strtolower($data['status'] ?? '');
        $sn             = (!empty($data['sn']))      ? $data['sn']      : null;
        $sn             = (!$sn && !empty($data['voucher'])) ? $data['voucher'] : $sn;
        $keterangan     = $data['productItem'] ?? ($data['productName'] ?? '');

        // Log field yang diekstrak
        Log::info('🔍 [GAMEZONE] Parsed callback', [
            'partner_id'      => $partnerId,
            'gamezone_order'  => $gamezonOrderId,
            'status'          => $statusRaw,
            'sn'              => $sn,
        ]);

        if (!$partnerId && !$gamezonOrderId) {
            Log::warning('⚠️ [GAMEZONE] Callback tidak punya partnerid maupun invoiceId', $raw);
            return response()->json(['message' => 'Missing identifier'], 400);
        }

        // ── Cari order: prioritas partnerid (=order_id kita) ─
        $order = null;

        if ($partnerId) {
            $order = Order::where('order_id', $partnerId)->first();
        }

        if (!$order && $gamezonOrderId) {
            $order = Order::where('ref_id', $gamezonOrderId)->first();
        }

        if (!$order) {
            // Coba cari di DigiflazzSellerOrder
            $sellerOrder = null;
            if ($partnerId) {
                $sellerOrder = DigiflazzSellerOrder::where('order_id', $partnerId)
                    ->orWhere('reference_number', $partnerId)
                    ->first();
            }

            if ($sellerOrder) {
                return $this->handleSellerOrder($sellerOrder, $statusRaw, $sn);
            }

            Log::warning("⚠️ [GAMEZONE] Order tidak ditemukan. partnerid={$partnerId}, invoiceId={$gamezonOrderId}");
            return response()->json(['message' => 'Order not found'], 404);
        }

        // ── Jangan proses ulang jika sudah final ─────────────
        if (in_array($order->buy_status, ['Sukses', 'Gagal', 'Batal'])) {
            Log::info("ℹ️ [GAMEZONE] Order {$order->order_id} sudah final ({$order->buy_status}), skip callback.");
            return response()->json(['message' => 'Already processed'], 200);
        }

        // ── Update status order ───────────────────────────────
        $buyStatus = $this->mapStatus($statusRaw);

        // Simpan gamezone order id ke ref_id jika belum ada
        $updateData = [
            'buy_status' => $buyStatus,
            'df_message' => $keterangan ?: "Gamezone: {$statusRaw}",
        ];

        if ($gamezonOrderId && empty($order->ref_id)) {
            $updateData['ref_id'] = $gamezonOrderId;
        }

        if ($sn) {
            $updateData['serial_number'] = $sn;
        }

        $order->update($updateData);

        Log::info("🔄 [GAMEZONE] Order {$order->order_id} status: {$statusRaw} → {$buyStatus}");

        // ── Notifikasi & Refund ───────────────────────────────
        if ($buyStatus === 'Sukses') {
            app(NotificationService::class)->orderSuccess($order);
            Log::info("✅ [GAMEZONE] Order sukses [{$order->order_id}]");

        } elseif ($buyStatus === 'Gagal') {
            app(NotificationService::class)->orderFailed($order);

            if ($order->payment_method === 'saldo') {
                app(RefundService::class)->refund($order, 'Refund otomatis: Gamezone callback ' . $statusRaw);
            }

            Log::warning("❌ [GAMEZONE] Order gagal [{$order->order_id}] status={$statusRaw}");
        }

        // ── Sync DigiflazzSeller jika terhubung ──────────────
        $this->syncDigiflazzSeller($order, $buyStatus, $sn);

        // ── Fire realtime events ──────────────────────────────
        event(new BuyStatusUpdated($order));
        event(new RealtimeTransaction($order));

        // ── Kirim callback ke REST API client ─────────────────
        if (!empty($order->callback_url)) {
            app(RestapiController::class)->sendCallback($order);
        }

        return response()->json(['message' => 'OK'], 200);
    }

    // =========================================================
    //  🔍 CEK STATUS MANUAL (admin panel / cron fallback)
    // =========================================================

    public function checkStatus(Request $request, string $orderId)
    {
        $order = Order::where('order_id', $orderId)
            ->where('provider', 'gamezone')
            ->first();

        if (!$order) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }

        $result = app(GamezoneService::class)->checkStatus($order);

        // Jika status berubah jadi final, kirim notif & event
        $order->refresh();
        if (in_array($order->buy_status, ['Sukses', 'Gagal'])) {
            event(new BuyStatusUpdated($order));
            event(new RealtimeTransaction($order));

            if (!empty($order->callback_url)) {
                app(RestapiController::class)->sendCallback($order);
            }
        }

        return response()->json($result);
    }

    // =========================================================
    //  🔧 HELPER: Handle Seller Order
    // =========================================================

    private function handleSellerOrder(DigiflazzSellerOrder $sellerOrder, string $statusRaw, ?string $sn): \Illuminate\Http\JsonResponse
    {
        $buyStatus = $this->mapStatus($statusRaw);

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
                    new \Illuminate\Http\Request([
                        'hp'         => $sellerOrder->target,
                        'pulsa_code' => $sellerOrder->code_product,
                        'ref_id'     => $sellerOrder->reference_number,
                    ]),
                    $sellerOrder->price
                );
        } catch (\Throwable $e) {
            Log::error('[GAMEZONE CALLBACK] Gagal callback DigiflazzSeller: ' . $e->getMessage());
        }

        return response()->json(['message' => 'OK'], 200);
    }

    // =========================================================
    //  🔧 HELPER: Sync DigiflazzSeller
    // =========================================================

    private function syncDigiflazzSeller(Order $order, string $buyStatus, ?string $sn): void
    {
        if (empty($order->digiflazz_seller_order_id)) {
            return;
        }

        try {
            $seller = DigiflazzSellerOrder::find($order->digiflazz_seller_order_id);
            if (!$seller) return;

            $seller->update([
                'buy_status'    => $buyStatus,
                'serial_number' => $sn ?? $seller->serial_number,
            ]);

            app(\App\Http\Controllers\Api\DigiflazzSellerController::class)
                ->sendCallbackToDigiflazzSeller(
                    $seller,
                    (object)[
                        'title' => $seller->product,
                        'code'  => $seller->code_product,
                    ],
                    new \Illuminate\Http\Request([
                        'hp'         => $seller->target,
                        'pulsa_code' => $seller->code_product,
                        'ref_id'     => $seller->reference_number,
                    ]),
                    $seller->price
                );
        } catch (\Throwable $e) {
            Log::error('[GAMEZONE CALLBACK] Gagal sync DigiflazzSeller: ' . $e->getMessage());
        }
    }

    // =========================================================
    //  🔧 HELPER: Map Status Gamezone → buy_status kita
    // =========================================================

    private function mapStatus(string $rawStatus): string
    {
        return match ($rawStatus) {
            'success'               => 'Sukses',
            'cancel', 'refund'      => 'Gagal',
            'processing', 'pending' => 'Proses',
            default                 => 'Proses',
        };
    }
}
