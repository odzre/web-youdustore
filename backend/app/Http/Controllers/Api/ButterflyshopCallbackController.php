<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Log;

class ButterflyshopCallbackController extends Controller
{
    public function handle(Request $request)
    {
        $payload = $request->all();
        
        Log::info('📥 [BUTTERFLYSHOP] Callback diterima', [
            'payload' => $payload,
            'ip' => $request->ip()
        ]);

        $reference = $payload['reference'] ?? null;
        $status    = $payload['status'] ?? null;
        $message   = $payload['message'] ?? '';
        $sn        = $payload['serial_number'] ?? null;

        if (!$reference || !$status) {
            Log::warning('⚠️ [BUTTERFLYSHOP] Callback tidak valid (reference atau status kosong)');
            return response()->json(['success' => false, 'message' => 'Parameter tidak lengkap'], 422);
        }

        $order = Order::where('ref_id', $reference)
            ->orWhere('order_id', $reference)
            ->first();

        if (!$order) {
            Log::warning("⚠️ [BUTTERFLYSHOP] Order tidak ditemukan: {$reference}");
            return response()->json(['success' => false, 'message' => 'Order tidak ditemukan'], 404);
        }

        // Jangan proses jika sudah Gagal/Sukses sebelumnya
        if (in_array($order->buy_status, ['Sukses', 'Gagal'])) {
            Log::info("ℹ️ [BUTTERFLYSHOP] Order {$order->order_id} sudah final ({$order->buy_status}), skip update.");
            return response()->json(['success' => true, 'message' => 'Callback diterima (sudah final)'], 200);
        }

        $vendorStatus = strtolower($status);

        switch ($vendorStatus) {
            case 'sukses':
            case 'sandbox - sukses':
            case 'success':
                $order->update([
                    'buy_status'    => 'Sukses',
                    'serial_number' => $sn ?? $order->serial_number,
                    'df_message'    => $message ?: 'Transaksi sukses dari Callback Butterflyshop.',
                ]);
                break;

            case 'gagal':
            case 'failed':
            case 'error':
                $order->update([
                    'buy_status' => 'Gagal',
                    'df_message' => $message ?: "Butterflyshop Callback: {$vendorStatus}",
                ]);
                // Bisa panggil NotificationService::notifyAdminOrderFailed di sini jika mau
                break;

            case 'proses':
            case 'pending':
            default:
                $order->update([
                    'buy_status' => 'Proses',
                    'df_message' => $message ?: "Butterflyshop Callback: {$vendorStatus}",
                ]);
                break;
        }

        Log::info("✅ [BUTTERFLYSHOP] Order {$order->order_id} diupdate via callback → {$order->buy_status}");

        return response()->json([
            'success' => true,
            'message' => 'Callback berhasil diproses'
        ], 200);
    }
}
