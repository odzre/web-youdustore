<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Order;
use App\Models\Deposit;
use App\Models\SaldoLog;
use App\Services\OdzreService;
use App\Services\NotificationService;
use App\Services\DigiflazzService;
use App\Services\VipResellerService;
use App\Services\MoogoldService;
use App\Services\ExcellStoreService;
use App\Services\AccountService;
use App\Services\YigamesService;
use App\Services\BostGameService;
use App\Services\TokovoucherService;
use App\Services\TokofransService;
use App\Services\StockService;
use App\Services\GamezoneService;
use App\Events\PaymentStatusUpdated;
use App\Events\DepositStatusUpdated;
use App\Events\RealtimeTransaction;
use App\Http\Controllers\Api\VoucherController;

/**
 * OdzreCallbackController
 *
 * Menerima webhook dari helper.odzre.my.id saat status pembayaran berubah.
 *
 * Format payload yang dikirim Odzre:
 * {
 *   "reffid":      "ODZRE-XXXXXXXXXXXX",
 *   "status":      "PAID" | "PENDING" | "EXPIRED",
 *   "nominal":     50000,
 *   "paid_at":     "2026-06-10T03:00:00.000Z",
 *   "mutation_data": { ... }
 * }
 *
 * Endpoint: POST /api/odzre/callback
 *
 * Mendukung:
 *   - ORDER  : bayar produk game (payment_code = reffid di tabel orders)
 *   - DEPOSIT: top up saldo     (payment_code = reffid di tabel deposits)
 */
class OdzreCallbackController extends Controller
{
    public function handle(Request $request)
    {
        Log::info('📩 [ODZRE CALLBACK] Diterima', $request->all());

        $reffid    = $request->input('reffid');
        $rawStatus = $request->input('status', '');

        if (!$reffid || !$rawStatus) {
            Log::warning('⚠️ [ODZRE CALLBACK] Payload tidak lengkap', $request->all());
            return response()->json(['message' => 'Payload tidak lengkap'], 400);
        }

        // Normalisasi status (handle PAID/paid/Paid, EXPIRED/expired, PENDING/pending)
        $status = OdzreService::normalizeStatus($rawStatus);

        Log::info("🔍 [ODZRE CALLBACK] reffid={$reffid}, status={$status}");

        // ── Cek ORDER terlebih dahulu ─────────────────────────
        $order = Order::where('payment_code', $reffid)->first();

        if ($order) {
            return $this->handleOrder($order, $status, $request);
        }

        // ── Cek DEPOSIT ───────────────────────────────────────
        $deposit = Deposit::where('payment_code', $reffid)->first();

        if ($deposit) {
            return $this->handleDeposit($deposit, $status);
        }

        Log::warning("⚠️ [ODZRE CALLBACK] Tidak ditemukan order/deposit untuk reffid={$reffid}");
        return response()->json(['message' => 'Data tidak ditemukan'], 404);
    }

    // =========================================================
    //  🎮 HANDLE ORDER (bayar produk)
    // =========================================================

    private function handleOrder(Order $order, string $status, Request $request): \Illuminate\Http\JsonResponse
    {
        // Anti-duplikat
        if ($order->payment_status === 'PAID') {
            Log::info("ℹ️ [ODZRE] Order {$order->order_id} sudah PAID, skip.");
            return response()->json(['message' => 'Already processed'], 200);
        }

        DB::transaction(function () use ($order, $status, $request) {
            $notifier = app(NotificationService::class);

            switch ($status) {

                case 'PAID':
                    $order->update([
                        'payment_status' => 'PAID',
                        'buy_status'     => 'Proses',
                    ]);

                    if ($order->user) {
                        SaldoLog::create([
                            'user_id'       => $order->user->id,
                            'type'          => 'info',
                            'amount'        => $order->total_price,
                            'amount_before' => $order->user->saldo,
                            'amount_after'  => $order->user->saldo,
                            'description'   => "{$order->games} - {$order->product} ({$order->payment_name})",
                            'order_id'      => $order->order_id,
                        ]);
                    }

                    if (!empty($order->voucher_id) && $order->discount_voucher > 0) {
                        try {
                            VoucherController::markAsUsed($order, $request);
                        } catch (\Throwable $e) {
                            Log::warning("⚠️ Voucher markAsUsed gagal: " . $e->getMessage());
                        }
                    }

                    $this->dispatchToProvider($order);

                    event(new PaymentStatusUpdated($order));
                    event(new RealtimeTransaction($order));
                    $notifier->paymentSuccess($order);

                    Log::info("✅ [ODZRE] Order {$order->order_id} PAID → provider {$order->provider}");
                    break;

                case 'EXPIRED':
                    $order->update([
                        'payment_status' => 'EXPIRED',
                        'buy_status'     => 'Batal',
                    ]);
                    event(new PaymentStatusUpdated($order));
                    $notifier->paymentExpired($order);
                    Log::info("⌛ [ODZRE] Order {$order->order_id} EXPIRED");
                    break;

                default:
                    Log::info("⏳ [ODZRE] Order {$order->order_id} masih PENDING");
                    break;
            }
        });

        return response()->json(['message' => 'OK'], 200);
    }

    // =========================================================
    //  💰 HANDLE DEPOSIT (top up saldo)
    // =========================================================

    private function handleDeposit(Deposit $deposit, string $status): \Illuminate\Http\JsonResponse
    {
        // Anti-duplikat
        if (in_array($deposit->payment_status, ['PAID', 'SUCCESS'])) {
            Log::info("ℹ️ [ODZRE] Deposit {$deposit->invoice_number} sudah PAID, skip.");
            return response()->json(['message' => 'Already processed'], 200);
        }

        DB::transaction(function () use ($deposit, $status) {
            $notifier = app(NotificationService::class);

            switch ($status) {

                case 'PAID':
                    $deposit->update([
                        'payment_status' => 'PAID',
                        'status_desc'    => 'Pembayaran berhasil via GoPay/OrderKuota (Odzre)',
                    ]);

                    $user = $deposit->user;
                    if ($user) {
                        $before = $user->saldo ?? 0;
                        $after  = $before + $deposit->amount;

                        $user->update(['saldo' => $after]);

                        SaldoLog::create([
                            'user_id'       => $user->id,
                            'type'          => 'credit',
                            'amount'        => $deposit->amount,
                            'amount_before' => $before,
                            'amount_after'  => $after,
                            'description'   => 'Deposit Saldo via ' . ($deposit->payment_name ?? 'Odzre'),
                            'order_id'      => $deposit->invoice_number,
                        ]);
                    }

                    $notifier->depositSuccess($deposit);
                    event(new DepositStatusUpdated($deposit));

                    Log::info("✅ [ODZRE] Deposit {$deposit->invoice_number} PAID — saldo +{$deposit->amount}");
                    break;

                case 'EXPIRED':
                    $deposit->update([
                        'payment_status' => 'EXPIRED',
                        'status_desc'    => 'Pembayaran kadaluarsa',
                    ]);
                    $notifier->depositExpired($deposit);
                    event(new DepositStatusUpdated($deposit));
                    Log::info("⌛ [ODZRE] Deposit {$deposit->invoice_number} EXPIRED");
                    break;

                default:
                    Log::info("⏳ [ODZRE] Deposit {$deposit->invoice_number} masih PENDING");
                    break;
            }
        });

        return response()->json(['message' => 'OK'], 200);
    }

    // =========================================================
    //  🔧 DISPATCH ke Provider Produk
    // =========================================================

    private function dispatchToProvider(Order $order): void
    {
        try {
            app(\App\Services\OrderProviderDispatcher::class)->dispatch($order);
        } catch (\Throwable $e) {
            Log::error("❌ [ODZRE] Dispatch gagal [{$order->order_id}]: " . $e->getMessage());
        }
    }
}
