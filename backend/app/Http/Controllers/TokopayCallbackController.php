<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\Order;
use App\Models\Deposit;
use App\Models\Setting;
use App\Models\SaldoLog;
use App\Events\PaymentStatusUpdated;
use App\Events\DepositStatusUpdated;
use App\Events\RealtimeTransaction;
use App\Services\NotificationService;
use App\Services\DigiflazzService;
use App\Services\VipResellerService;
use App\Services\MoogoldService;
use App\Services\ExcellStoreService;
use App\Services\AccountService;
use App\Services\YigamesService;
use App\Services\BostGameService;
use App\Services\TokofransService;
use App\Services\TokovoucherService;
use App\Services\UniPlayService;
use App\Services\StockService;
use App\Http\Controllers\Api\VoucherController;
use Illuminate\Support\Facades\DB;

class TokopayCallbackController extends Controller
{
    private $tokopayMerchantId;
    private $tokopaySecretKey;

    private $allowedIps = [
        '178.128.104.179',
        '103.191.63.151',
    ];

    public function __construct()
    {
        $settings = Setting::all()->pluck('value', 'key');
        $this->tokopayMerchantId = $settings['tokopay.merchant_id'] ?? null;
        $this->tokopaySecretKey  = $settings['tokopay.secret_key'] ?? null;
    }

    public function handle(Request $request)
    {
        Log::info('📩 [Tokopay Callback] IP:', ['ip' => $request->ip()]);
        Log::info('📦 [Tokopay Callback] Payload:', $request->all());

        // ✅ Validasi IP
        if (!in_array($request->ip(), $this->allowedIps)) {
            return response()->json(['status' => false, 'message' => 'Unauthorized IP'], 403);
        }

        $data = $request->all();
        $reff = $data['reff_id'] ?? $data['reference'] ?? null;
        $signature = $data['signature'] ?? null;
        $status = strtolower($data['status'] ?? '');

        // ✅ Validasi field wajib
        if (!$reff || !$signature || !$status) {
            return response()->json(['status' => false, 'message' => 'Missing required fields'], 400);
        }

        // ✅ Validasi signature Tokopay
        $expectedSignature = md5($this->tokopayMerchantId . ':' . $this->tokopaySecretKey . ':' . $reff);
        if ($expectedSignature !== $signature) {
            Log::warning('🚫 Invalid Tokopay signature', [
                'expected' => $expectedSignature,
                'got' => $signature,
            ]);
            return response()->json(['status' => false, 'message' => 'Invalid signature'], 401);
        }

        $notifier = app(NotificationService::class);

        // ✅ Deteksi transaksi dari database
        $deposit = Deposit::where('invoice_number', $reff)->first();
        $order   = !$deposit ? Order::where('order_id', $reff)->first() : null;

        if (!$deposit && !$order) {
            Log::warning("⚠️ [Tokopay Callback] Tidak ditemukan di Deposit maupun Order untuk reff_id: {$reff}");
            return response()->json(['status' => false, 'message' => 'Record not found'], 404);
        }

        // ============================================================
        // 🟢 Jika DEPOSIT
        // ============================================================
        if ($deposit) {

            DB::transaction(function () use ($deposit, $notifier, $status) {

                $deposit->refresh();

                if (in_array($deposit->payment_status, ['PAID', 'SUCCESS'])) {
                    return;
                }

                switch ($status) {

                    case 'success':
                    case 'completed':
                    case 'paid':

                        $deposit->update([
                            'payment_status' => 'PAID',
                            'status_desc' => 'Pembayaran berhasil melalui Tokopay',
                        ]);

                        $user = $deposit->user;

                        if ($user) {
                            $before = $user->saldo ?? 0;
                            $after  = $before + $deposit->amount; // ✅ FIX

                            $user->update(['saldo' => $after]);

                            \App\Models\SaldoLog::create([
                                'user_id'       => $user->id,
                                'type'          => 'credit',
                                'amount'        => $deposit->amount,
                                'amount_before' => $before,
                                'amount_after'  => $after,
                                'description'   => 'Deposit Saldo',
                                'order_id'      => $deposit->invoice_number,
                            ]);
                        }

                        $notifier->depositSuccess($deposit);
                        event(new DepositStatusUpdated($deposit));
                        break;


                    case 'expired':

                        $deposit->update([
                            'payment_status' => 'EXPIRED',
                            'status_desc' => 'Pembayaran kadaluarsa',
                        ]);

                        $notifier->depositExpired($deposit);
                        break;


                    case 'failed':

                        $deposit->update([
                            'payment_status' => 'FAILED',
                            'status_desc' => 'Pembayaran gagal',
                        ]);

                        break;

                    default:
                        return;
                }
            });

            return response()->json(['status' => true]);
        }

        // ============================================================
        // 🎮 Jika ORDER
        // ============================================================
        if ($order) {
            if (in_array($order->payment_status, ['PAID', 'SUCCESS'])) {
                return response()->json(['status' => true, 'message' => 'Already processed']);
            }

            switch ($status) {
                case 'success':
                case 'completed':
                case 'paid':
                    $order->update([
                        'payment_status' => 'PAID',
                        'buy_status' => 'Proses',
                    ]);

                    $user = $order->user;
                    if ($user && $user->id) {
                        $before = $user->saldo;
                        $after  = $user->saldo;

                        $description = sprintf(
                            '%s - %s (%s)',
                            $order->games ?? 'Unknown Game',
                            $order->product ?? 'Unknown Product',
                            $order->payment_name ?? 'Payment Gateway'
                        );

                        SaldoLog::create([
                            'user_id'       => $user->id,
                            'type'          => 'info',
                            'amount'        => $order->total_price,
                            'amount_before' => $before,
                            'amount_after'  => $after,
                            'description'   => $description,
                            'order_id'      => $order->order_id,
                        ]);
                    }

                    // 🔁 Jalankan provider
                    VoucherController::markAsUsed($order, $request);
                    app(\App\Services\OrderProviderDispatcher::class)->dispatch($order);

                    event(new PaymentStatusUpdated($order));
                    event(new RealtimeTransaction($order));
                    $notifier->paymentSuccess($order);
                    $notifier->notifyAdmin($order);
                    break;

                case 'expired':
                    $order->update([
                        'payment_status' => 'EXPIRED',
                        'buy_status' => 'Batal',
                    ]);
                    $notifier->paymentExpired($order);
                    Log::info("⌛ [Tokopay Order] Kadaluarsa: {$order->order_id}");
                    break;

                case 'failed':
                    $order->update([
                        'payment_status' => 'FAILED',
                        'buy_status' => 'Batal',
                    ]);
                    Log::info("❌ [Tokopay Order] Gagal: {$order->order_id}");
                    break;

                default:
                    return response()->json(['status' => false, 'message' => 'Unknown status'], 400);
            }

            return response()->json(['status' => true]);
        }
    }
}
