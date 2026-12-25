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

class GenspayCallbackController extends Controller
{
    private $apiKey;

    public function __construct()
    {
        $this->apiKey = Setting::where('key', 'genspay.api_key')->value('value');
    }

    public function handle(Request $request)
    {
        // 1. Verifikasi signature: sha256(rawBody + apiKey)
        $rawBody = $request->getContent();
        $callbackSignature = $request->header('X-GensPay-Signature');

        if (!$callbackSignature) {
            Log::warning('GENSPAY Callback: Missing signature', ['ip' => $request->ip()]);
            return response()->json(['success' => false, 'message' => 'Missing signature'], 401);
        }

        $expected = hash('sha256', $rawBody . $this->apiKey);

        // Fallback: verifikasi dengan json_encode re-encoded (variasi serialize)
        if (!hash_equals($expected, (string) $callbackSignature)) {
            $data = $request->all();
            $expectedAlt = hash('sha256', json_encode($data) . $this->apiKey);
            if (!hash_equals($expectedAlt, (string) $callbackSignature)) {
                Log::warning('GENSPAY Callback: Invalid signature', [
                    'ip'       => $request->ip(),
                    'expected' => $expected,
                    'received' => $callbackSignature,
                ]);
                return response()->json(['success' => false, 'message' => 'Invalid signature'], 401);
            }
        }

        // 2. Parse payload
        $data   = $request->all();
        $event  = $data['event'] ?? null;
        $trx    = $data['data'] ?? [];

        $orderId = $trx['order_id'] ?? null;
        $status  = $trx['status'] ?? null;
        $paidAt  = $trx['completed_at'] ?? null;

        if (!$orderId || !$status) {
            return response()->json(['success' => false, 'message' => 'Missing parameters'], 400);
        }

        Log::info("GENSPAY Callback [{$orderId}]: status={$status}", $data);

        // 3. Cari Order berdasarkan order_id (GensPay memakai order_id merchant)
        $order = Order::where('order_id', $orderId)->first();

        if ($order) {
            return $this->handleOrderCallback($order, $status, $paidAt, $request);
        }

        // 4. Jika bukan order, cek deposit
        $deposit = Deposit::where('invoice_number', $orderId)->first();

        if ($deposit) {
            return $this->handleDepositCallback($deposit, $status, $paidAt);
        }

        Log::warning("GENSPAY Callback: No order/deposit found for order_id: {$orderId}");
        return response()->json(['success' => false, 'message' => "No order/deposit found: {$orderId}"], 404);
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
                    $paymentName  = $order->payment_name ?? 'GensPay';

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
                Log::warning("GENSPAY Callback: Unknown status '{$status}' for order {$order->order_id}");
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
                        'description'   => "Deposit via GensPay ({$deposit->invoice_number})",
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
            Log::error("[GENSPAY] Provider {$order->provider} error: {$e->getMessage()}");
            $order->update([
                'buy_status' => 'Gagal',
                'df_message' => $e->getMessage(),
            ]);
        }
    }
}
