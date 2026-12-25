<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\Order;
use App\Events\BuyStatusUpdated;
use App\Events\RealtimeTransaction;
use App\Services\NotificationService;
use App\Services\RefundService;

class ExcellStoreCallbackController extends Controller
{
    public function callback(Request $request)
    {
        return $this->process($request);
    }

    public function handle(Request $request)
    {
        return $this->process($request);
    }

    private function process(Request $request)
    {
        // Terima JSON atau form
        $payload = $request->json()->all();
        if (empty($payload)) {
            $payload = $request->all();
        }

        $data = $payload['data'] ?? $payload;

        $invoiceId = $data['invoiceId'] ?? $data['invoice_id'] ?? null;
        $partnerId = $data['partnerid'] ?? $data['partner_id'] ?? null;
        $statusRaw = strtolower($data['status'] ?? '');
        $sn        = $data['sn'] ?? $data['keterangan'] ?? null;
        $message   = $payload['message'] ?? $data['message'] ?? null;

        if (!$invoiceId && !$partnerId) {
            Log::error('[EXCELLSTORE CALLBACK] Missing invoiceId/partnerid', $data);
            return response()->json(['success' => false, 'message' => 'INVALID_PAYLOAD'], 400);
        }

        $order = Order::where('order_id', $partnerId)
            ->orWhere('ref_id', $invoiceId)
            ->first();

        if (!$order) {
            Log::error('[EXCELLSTORE CALLBACK] Order not found', compact('invoiceId', 'partnerId'));
            return response()->json(['success' => false, 'message' => 'ORDER_NOT_FOUND'], 404);
        }

        $buyStatus = match ($statusRaw) {
            'success'                 => 'Sukses',
            'pending', 'processing'   => 'Proses',
            'refund', 'cancel'        => 'Batal',
            'failed'                  => 'Gagal',
            default                   => 'Unknown',
        };

        // Abaikan jika status sama (duplikat)
        if ($order->buy_status === $buyStatus && ($sn ? $order->serial_number === $sn : true)) {
            return response()->json(['success' => true, 'message' => 'DUPLICATE_IGNORED']);
        }

        // Update order
        $order->update([
            'buy_status'    => $buyStatus,
            'serial_number' => $sn ?? $order->serial_number,
            'df_message'    => $message ?? $order->df_message,
            'ref_id'        => $invoiceId ?: $order->ref_id,
        ]);

        if (in_array($buyStatus, ['Gagal', 'Batal']) && $order->payment_method === 'saldo') {

            // Ubah status menjadi Batal (aturan internal)
            $order->update([
                'buy_status' => 'Batal'
            ]);

            // Refund aman (anti double)
            app(RefundService::class)->refund(
                $order,
                'Refund ExcellStore (callback provider)'
            );
        }
        if ($buyStatus === 'Sukses') {
            try {
                app(NotificationService::class)->orderSuccess($order);
            } catch (\Throwable $e) {
                Log::error("❌ [EXCELLSTORE CALLBACK] Gagal kirim notifikasi sukses: " . $e->getMessage());
            }
        }

        // 🧨 Kirim notifikasi kalau gagal
        if ($buyStatus === 'Gagal') {
            try {
                app(NotificationService::class)->orderFailed($order);
            } catch (\Throwable $e) {
                Log::error("❌ [EXCELLSTORE CALLBACK] Gagal kirim notifikasi gagal: " . $e->getMessage());
            }
        }

        // 🔄 Trigger event realtime (update di frontend)
        event(new BuyStatusUpdated($order));
        event(new RealtimeTransaction($order));

        return response()->json(['success' => true, 'message' => 'Callback processed successfully']);
    }
}
