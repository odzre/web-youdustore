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
use App\Services\TokovoucherService;
use App\Services\AccountService;
use App\Services\TokofransService;
use App\Services\StockService;
use App\Http\Controllers\Api\VoucherController;

class PayinCallbackController extends Controller
{
    private $webhookSecret;

    public function __construct()
    {
        $this->webhookSecret = Setting::where('key', 'payin.webhook_secret')->value('value');
    }

    public function handle(Request $request)
    {
        // 1. Verifikasi HMAC-SHA256 Signature
        $callbackSignature = $request->header('X-Callback-Signature');
        $rawBody = $request->getContent();
        $expectedSignature = hash_hmac('sha256', $rawBody, trim($this->webhookSecret));

        if (!hash_equals($expectedSignature, (string) $callbackSignature)) {
            Log::warning('PAYIN Callback: Invalid signature', [
                'ip' => $request->ip(),
                'expected' => $expectedSignature,
                'received' => $callbackSignature,
            ]);
            return response()->json(['success' => false, 'message' => 'Invalid signature'], 401);
        }

        // 2. Parse data webhook
        $data = $request->all();
        $reference  = $data['reference'] ?? null;
        $status     = $data['status'] ?? null;
        $amount     = $data['amount'] ?? null;
        $paidAt     = $data['paid_at'] ?? null;
        $isTest     = $data['test'] ?? false;

        if (!$reference || !$status) {
            return response()->json(['success' => false, 'message' => 'Missing parameters'], 400);
        }

        // Skip test webhook
        if ($isTest) {
            Log::info("PAYIN Callback: Test webhook received", $data);
            return response()->json(['success' => true, 'message' => 'Test webhook received']);
        }

        Log::info("PAYIN Callback [{$reference}]: status={$status}", $data);

        // 3. Cari Order berdasarkan PAYIN reference
        //    - Order baru: reference tersimpan di payment_instructions JSON (payin_reference)
        //    - Order lama: reference bisa ada di payment_code URL (qr_url)
        $order = Order::where('payment_instructions', 'LIKE', "%{$reference}%")
            ->orWhere('payment_code', 'LIKE', "%{$reference}%")
            ->first();

        if ($order) {
            return $this->handleOrderCallback($order, $status, $paidAt, $request);
        }

        // 4. Jika bukan order, cek apakah ini deposit
        $deposit = Deposit::where('payment_instructions', 'LIKE', "%{$reference}%")
            ->orWhere('payment_code', 'LIKE', "%{$reference}%")
            ->first();

        if ($deposit) {
            return $this->handleDepositCallback($deposit, $status, $paidAt);
        }

        Log::warning("PAYIN Callback: No order/deposit found for reference: {$reference}");
        return response()->json(['success' => false, 'message' => "No order/deposit found: {$reference}"], 404);
    }

    /**
     * Handle callback untuk Order (pembelian produk).
     */
    private function handleOrderCallback(Order $order, string $status, ?string $paidAt, Request $request)
    {
        // Guard: sudah diproses
        if (in_array($order->payment_status, ['PAID', 'SUCCESS'])) {
            return response()->json(['success' => true, 'message' => 'Already processed']);
        }

        $notifier = app(NotificationService::class);

        switch (strtolower($status)) {
            case 'success':
                $order->update([
                    'payment_status' => 'PAID',
                    'buy_status'     => 'Proses',
                ]);

                // Catat mutasi jika user login
                $user = $order->user;
                if ($user && $user->id) {
                    $amountBefore = $user->saldo;
                    $amountAfter  = $user->saldo;

                    $gameTitle    = $order->games ?? 'Unknown Game';
                    $productTitle = $order->product ?? 'Unknown Product';
                    $paymentName  = $order->payment_name ?? 'PAYIN';

                    SaldoLog::create([
                        'user_id'       => $user->id,
                        'type'          => 'info',
                        'amount'        => $order->total_price,
                        'amount_before' => $amountBefore,
                        'amount_after'  => $amountAfter,
                        'description'   => "{$gameTitle} - {$productTitle} ({$paymentName})",
                        'order_id'      => $order->order_id,
                    ]);
                }

                // Gunakan voucher jika ada
                try {
                    VoucherController::markAsUsed($order, $request);
                    Log::info("🎟️ Voucher digunakan untuk order {$order->order_id}");
                } catch (\Throwable $v) {
                    Log::error("⚠️ Gagal tandai voucher: " . $v->getMessage());
                }

                // Proses ke provider/supplier
                $this->processProviderTransaction($order);

                event(new PaymentStatusUpdated($order));
                event(new RealtimeTransaction($order));
                $notifier->paymentSuccess($order);
                break;

            case 'expired':
                $order->update([
                    'payment_status' => 'EXPIRED',
                    'buy_status'     => 'Batal',
                ]);
                $notifier->paymentExpired($order);
                break;

            case 'failed':
                $order->update([
                    'payment_status' => 'FAILED',
                    'buy_status'     => 'Batal',
                ]);
                break;

            default:
                Log::warning("PAYIN Callback: Unknown status '{$status}' for order {$order->order_id}");
                return response()->json(['success' => false, 'message' => 'Unknown status'], 400);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Handle callback untuk Deposit (top-up saldo member).
     */
    private function handleDepositCallback(Deposit $deposit, string $status, ?string $paidAt)
    {
        // Guard: sudah diproses
        if (in_array($deposit->payment_status, ['PAID', 'SUCCESS'])) {
            return response()->json(['success' => true, 'message' => 'Already processed']);
        }

        switch (strtolower($status)) {
            case 'success':
                $deposit->update([
                    'payment_status' => 'PAID',
                    'paid_at'        => $paidAt ? now()->parse($paidAt) : now(),
                ]);

                // Credit saldo user
                $user = $deposit->user;
                if ($user) {
                    $amountBefore = $user->saldo;
                    $user->increment('saldo', $deposit->amount);
                    $amountAfter = $user->fresh()->saldo;

                    SaldoLog::create([
                        'user_id'       => $user->id,
                        'type'          => 'credit',
                        'amount'        => $deposit->amount,
                        'amount_before' => $amountBefore,
                        'amount_after'  => $amountAfter,
                        'description'   => "Deposit via PAYIN ({$deposit->invoice_number})",
                        'order_id'      => $deposit->invoice_number,
                    ]);
                }

                event(new DepositStatusUpdated($deposit));
                break;

            case 'expired':
                $deposit->update([
                    'payment_status' => 'EXPIRED',
                ]);
                break;

            case 'failed':
                $deposit->update([
                    'payment_status' => 'FAILED',
                ]);
                break;

            default:
                return response()->json(['success' => false, 'message' => 'Unknown status'], 400);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Route order ke provider/supplier yang sesuai.
     */
    private function processProviderTransaction(Order $order)
    {
        try {
            app(\App\Services\OrderProviderDispatcher::class)->dispatch($order);
        } catch (\Throwable $e) {
            Log::error("[PAYIN] Provider {$order->provider} error: {$e->getMessage()}");
            $order->update([
                'buy_status' => 'Gagal',
                'df_message' => $e->getMessage(),
            ]);
        }
    }
}
