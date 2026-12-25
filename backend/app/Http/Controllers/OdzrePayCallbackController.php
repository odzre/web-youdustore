<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Config;
use App\Models\Order;
use App\Models\Deposit;
use App\Models\SaldoLog;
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
use App\Services\MytopupkuService;
use App\Events\PaymentStatusUpdated;
use App\Events\DepositStatusUpdated;
use App\Events\RealtimeTransaction;
use App\Http\Controllers\Api\VoucherController;

class OdzrePayCallbackController extends Controller
{
    public function handle(Request $request)
    {
        $rawBody = (string) $request->getContent();

        Log::info('[ODZREPAY][CALLBACK] HIT', [
            'ip' => $request->ip(),
            'event' => $request->header('X-Odzre-Event'),
            'content_length' => $request->header('content-length'),
        ]);

        // 1. Verifikasi signature HMAC-SHA256 atas raw body (wajib)
        $secret = (string) Config::get('services.odzrepay.webhook_secret', '');
        $signature = (string) $request->header('X-Odzre-Signature', '');

        if ($secret === '') {
            Log::error('[ODZREPAY][CALLBACK] WEBHOOK_SECRET_NOT_SET');

            return response()->json(['success' => false, 'message' => 'Webhook secret not configured'], 500);
        }

        if ($signature === '' || strlen($signature) !== 64 || !ctype_xdigit($signature)) {
            Log::warning('[ODZREPAY][CALLBACK] INVALID_SIGNATURE_FORMAT', ['ip' => $request->ip()]);

            return response()->json(['success' => false, 'message' => 'Invalid signature'], 401);
        }

        $expected = hash_hmac('sha256', $rawBody, $secret);

        if (!hash_equals($expected, strtolower($signature))) {
            Log::warning('[ODZREPAY][CALLBACK] SIGNATURE_MISMATCH', ['ip' => $request->ip()]);

            return response()->json(['success' => false, 'message' => 'Invalid signature'], 401);
        }

        // 2. Parse payload
        $json = json_decode($rawBody, true);

        if (!is_array($json)) {
            Log::warning('[ODZREPAY][CALLBACK] INVALID_JSON', ['raw' => mb_substr($rawBody, 0, 500)]);

            return response()->json(['success' => false, 'message' => 'Invalid JSON'], 400);
        }

        $paymentCode = trim((string) ($json['order_id'] ?? ''));
        $status = strtolower(trim((string) ($json['status'] ?? '')));
        $event = (string) ($json['event'] ?? '');

        if ($paymentCode === '' || $status === '') {
            Log::warning('[ODZREPAY][CALLBACK] MISSING_FIELDS', ['json' => $json]);

            return response()->json(['success' => false, 'message' => 'Missing order_id/status'], 400);
        }

        // 3. Hanya proses event transaction.paid
        if ($event !== 'transaction.paid' || $status !== 'paid') {
            Log::info('[ODZREPAY][CALLBACK] IGNORED', ['payment_code' => $paymentCode, 'event' => $event, 'status' => $status]);

            return response()->json(['success' => true, 'message' => 'Ignored']);
        }

        // 4. Cari ORDER lalu DEPOSIT (payment_code = orderId/invoice kita)
        $order = Order::where('payment_code', $paymentCode)->first();

        if ($order) {
            return $this->processPaidOrder($order);
        }

        $deposit = Deposit::where('payment_code', $paymentCode)->first();

        if ($deposit) {
            return $this->processPaidDeposit($deposit);
        }

        Log::warning('[ODZREPAY][CALLBACK] NOT_FOUND', ['payment_code' => $paymentCode]);

        return response()->json(['success' => true, 'message' => 'Data tidak ditemukan']);
    }

    // =========================================================
    //  PROSES ORDER PAID
    // =========================================================
    public function processPaidOrder(Order $order): \Illuminate\Http\JsonResponse
    {
        if ($order->payment_status === 'PAID') {
            Log::info("[ODZREPAY] Order {$order->order_id} sudah PAID, skip.");

            return response()->json(['success' => true, 'message' => 'Already processed']);
        }

        DB::transaction(function () use ($order) {
            $notifier = app(NotificationService::class);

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
                    VoucherController::markAsUsed($order, new Request());
                } catch (\Throwable $e) {
                    Log::warning("[ODZREPAY] Voucher markAsUsed gagal: " . $e->getMessage());
                }
            }

            $this->dispatchToProvider($order);

            event(new PaymentStatusUpdated($order));
            event(new RealtimeTransaction($order));
            $notifier->paymentSuccess($order);

            Log::info("[ODZREPAY] Order {$order->order_id} PAID -> provider {$order->provider}");
        });

        return response()->json(['success' => true, 'message' => 'OK'], 200);
    }

    // =========================================================
    //  PROSES DEPOSIT PAID
    // =========================================================
    public function processPaidDeposit(Deposit $deposit): \Illuminate\Http\JsonResponse
    {
        if (in_array($deposit->payment_status, ['PAID', 'SUCCESS'])) {
            Log::info("[ODZREPAY] Deposit {$deposit->invoice_number} sudah PAID, skip.");

            return response()->json(['success' => true, 'message' => 'Already processed']);
        }

        DB::transaction(function () use ($deposit) {
            $notifier = app(NotificationService::class);

            $deposit->update([
                'payment_status' => 'PAID',
                'status_desc'    => 'Pembayaran berhasil via QRIS (OdzrePay)',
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
                    'description'   => 'Deposit Saldo via ' . ($deposit->payment_name ?? 'OdzrePay'),
                    'order_id'      => $deposit->invoice_number,
                ]);
            }

            $notifier->depositSuccess($deposit);
            event(new DepositStatusUpdated($deposit));

            Log::info("[ODZREPAY] Deposit {$deposit->invoice_number} PAID - saldo +{$deposit->amount}");
        });

        return response()->json(['success' => true, 'message' => 'OK'], 200);
    }

    // =========================================================
    //  DISPATCH ke Provider Produk
    // =========================================================
    private function dispatchToProvider(Order $order): void
    {
        try {
            app(\App\Services\OrderProviderDispatcher::class)->dispatch($order);
        } catch (\Throwable $e) {
            Log::error("[ODZREPAY] Dispatch gagal [{$order->order_id}]: " . $e->getMessage());
        }
    }
}
