<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Models\Order;
use App\Models\Deposit;
use App\Models\SaldoLog;
use App\Services\NotificationService;
use App\Services\DigiflazzService;
use App\Services\VipResellerService;
use App\Services\MoogoldService;
use App\Services\ExcellStoreService;
use App\Services\AccountService;
use App\Services\TokofransService;
use App\Services\StockService;
use App\Http\Controllers\Api\VoucherController;
use App\Events\PaymentStatusUpdated;
use App\Events\RealtimeTransaction;

class IpaymuCallbackController extends Controller
{
    public function handle(Request $request)
    {
        Log::info('[IPAYMU CALLBACK]', $request->all());

        $data = $request->all();
        $reference = $data['reference_id'] ?? $data['sid'] ?? $data['trx_id'] ?? null;
        $statusRaw = strtolower($data['status'] ?? '');

        if (!$reference) {
            Log::warning('[IPAYMU CALLBACK] reference_id kosong');
            return response()->json(['status' => false, 'message' => 'reference_id kosong'], 400);
        }

        // Normalisasi status
        $status = match ($statusRaw) {
            'berhasil' => 'Success',
            'pending'  => 'Pending',
            'expired'  => 'Expired',
            default    => ucfirst($statusRaw),
        };

        $notifier = app(NotificationService::class);

        // ============================================================
        // 🟢 DEPOSIT
        // ============================================================
        $isDeposit = str_starts_with($reference, 'DEP') || str_starts_with($reference, 'NVDDEPO');
        if ($isDeposit) {
            $deposit = Deposit::where('invoice_number', $reference)->first();

            if (!$deposit) {
                Log::warning("[IPAYMU CALLBACK] Deposit tidak ditemukan untuk {$reference}");
                return response()->json(['status' => false, 'message' => 'Deposit not found'], 404);
            }

            if (in_array($deposit->payment_status, ['PAID', 'SUCCESS'])) {
                return response()->json(['status' => true, 'message' => 'Already processed']);
            }

            switch ($status) {
                case 'Success':
                    DB::transaction(function () use ($deposit) {
                        $deposit->update([
                            'payment_status' => 'PAID',
                            'status_desc'    => 'Pembayaran berhasil (iPaymu)',
                        ]);

                        $user = $deposit->user;
                        if ($user) {
                            $before = $user->saldo;
                            $after  = $before + $deposit->total_amount;
                            $user->update(['saldo' => $after]);

                            SaldoLog::create([
                                'user_id'       => $user->id,
                                'type'          => 'credit',
                                'amount'        => $deposit->total_amount,
                                'amount_before' => $before,
                                'amount_after'  => $after,
                                'description'   => 'Deposit Saldo (iPaymu)',
                                'order_id'      => $deposit->invoice_number,
                            ]);
                        }
                    });

                    $notifier->depositSuccess($deposit);
                    Log::info("✅ [IPAYMU DEPOSIT] {$deposit->invoice_number} sukses");
                    break;

                case 'Expired':
                    $deposit->update([
                        'payment_status' => 'EXPIRED',
                        'status_desc'    => 'Pembayaran kadaluarsa (iPaymu)',
                    ]);
                    Log::info("⌛ [IPAYMU DEPOSIT] {$deposit->invoice_number} kadaluarsa");
                    break;

                default:
                    $deposit->update([
                        'payment_status' => 'FAILED',
                        'status_desc'    => 'Pembayaran gagal / tidak dikenali (iPaymu)',
                    ]);
                    Log::info("❌ [IPAYMU DEPOSIT] {$deposit->invoice_number} gagal");
            }

            return response()->json(['status' => true]);
        }

        // ============================================================
        // 🎮 ORDER
        // ============================================================
        $order = Order::where('order_id', $reference)->first();
        if (!$order) {
            Log::warning("[IPAYMU CALLBACK] Order tidak ditemukan untuk {$reference}");
            return response()->json(['status' => false, 'message' => 'Order not found'], 404);
        }

        if (in_array($order->payment_status, ['PAID', 'SUCCESS'])) {
            Log::info("[IPAYMU CALLBACK] Order {$reference} sudah pernah diproses sebelumnya");
            return response()->json(['status' => true, 'message' => 'Already processed']);
        }

        switch ($status) {
            case 'Success':
                try {
                    DB::transaction(function () use ($order, $request, $notifier) {

                        $order->update([
                            'payment_status' => 'PAID',
                            'buy_status'     => 'Proses',
                        ]);

                        // ✅ Gunakan voucher jika ada
                        try {
                            VoucherController::markAsUsed($order, $request);
                            Log::info("🎟️ Voucher digunakan untuk order {$order->order_id}");
                        } catch (\Throwable $v) {
                            Log::error("⚠️ Gagal tandai voucher digunakan untuk order {$order->order_id}: " . $v->getMessage());
                        }

                        // 🔁 Jalankan provider otomatis
                        try {
                            app(\App\Services\OrderProviderDispatcher::class)->dispatch($order);
                        } catch (\Throwable $e) {
                            Log::error("❌ [IPAYMU CALLBACK] Gagal proses provider {$order->provider}: " . $e->getMessage());
                        }

                        event(new PaymentStatusUpdated($order));
                        event(new RealtimeTransaction($order));

                        $notifier->paymentSuccess($order);
                        Log::info("✅ [IPAYMU CALLBACK] Order {$order->order_id} sukses, lanjut ke provider {$order->provider}");
                    });
                } catch (\Throwable $e) {
                    Log::error("[IPAYMU CALLBACK] Error saat proses transaksi {$order->order_id}: " . $e->getMessage());
                }
                break;

            case 'Expired':
                $order->update([
                    'payment_status' => 'EXPIRED',
                    'buy_status'     => 'Batal',
                ]);
                $notifier->paymentExpired($order);
                Log::info("⌛ [IPAYMU CALLBACK] Order {$order->order_id} kadaluarsa");
                break;

            case 'Pending':
                $order->update([
                    'payment_status' => 'PENDING',
                    'buy_status'     => 'Menunggu',
                ]);
                Log::info("⏳ [IPAYMU CALLBACK] Order {$order->order_id} masih pending");
                break;

            default:
                $order->update([
                    'payment_status' => 'FAILED',
                    'buy_status'     => 'Batal',
                ]);
                Log::info("❌ [IPAYMU CALLBACK] Order {$order->order_id} gagal");
                break;
        }

        return response()->json(['status' => true]);
    }
}
