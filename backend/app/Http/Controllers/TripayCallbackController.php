<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\Order;
use App\Models\Setting;
use App\Models\SaldoLog;
use App\Events\PaymentStatusUpdated;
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

class TripayCallbackController extends Controller
{
    private $privateKey;

    private $allowedIps = [
        '95.111.200.230',
        '2a04:3543:1000:2310:ac92:4cff:fe87:63f9',
        '127.0.0.1',
    ];

    public function __construct()
    {
        $settings = Setting::all()->pluck('value', 'key');
        $this->privateKey = $settings['tripay.privatekey'] ?? null;
    }

    public function handle(Request $request)
    {
        if (!$this->isValidIp($request->ip())) {
            Log::warning("Unauthorized Tripay callback attempt from IP: " . $request->ip());
            return response()->json(['success' => false, 'message' => 'Unauthorized IP'], 403);
        }

        $callbackSignature = $request->header('X-Callback-Signature');
        $json = json_encode(json_decode($request->getContent(), true), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $signature = hash_hmac('sha256', $json, trim($this->privateKey));

        if ($signature !== (string) $callbackSignature) {
            return response()->json(['success' => false, 'message' => 'Invalid signature'], 401);
        }

        if ($request->header('X-Callback-Event') !== 'payment_status') {
            return response()->json(['success' => false, 'message' => 'Unrecognized callback event'], 400);
        }

        $data = json_decode($json, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return response()->json(['success' => false, 'message' => 'Invalid JSON'], 400);
        }

        if (!isset($data['is_closed_payment']) || $data['is_closed_payment'] != 1) {
            return response()->json(['success' => false, 'message' => 'Payment not closed'], 400);
        }

        $merchant_ref = $data['merchant_ref'];
        $status = strtoupper($data['status']);

        $order = Order::where('order_id', $merchant_ref)->first();
        if (!$order) {
            return response()->json(['success' => false, 'message' => "No order found: $merchant_ref"], 404);
        }

        if (in_array($order->payment_status, ['PAID', 'SUCCESS'])) {
            return response()->json(['success' => true, 'message' => 'Already processed']);
        }

        $notifier = app(NotificationService::class);

        switch ($status) {
            /* =======================================================
             * ✅ STATUS: PAID
             * ======================================================= */
            case 'PAID':
                $order->update([
                    'payment_status' => 'PAID',
                    'buy_status'     => 'Proses',
                ]);

                // ✅ Catat mutasi hanya jika user login
                $user = $order->user;
                if ($user && $user->id) {
                    $amountBefore = $user->saldo;
                    $amountAfter  = $user->saldo; // tidak ubah saldo untuk payment gateway

                    $gameTitle    = $order->games ?? 'Unknown Game';
                    $productTitle = $order->product ?? 'Unknown Product';
                    $paymentName  = $order->payment_name ?? 'Tripay';

                    $description = "{$gameTitle} - {$productTitle} ({$paymentName})";

                    SaldoLog::create([
                        'user_id'       => $user->id,
                        'type'          => 'info',
                        'amount'        => $order->total_price,
                        'amount_before' => $amountBefore,
                        'amount_after'  => $amountAfter,
                        'description'   => $description,
                        'order_id'      => $order->order_id,
                    ]);
                }

                // ✅ Gunakan voucher jika ada
                try {
                    VoucherController::markAsUsed($order, $request);
                    Log::info("🎟️ Voucher digunakan untuk order {$order->order_id}");
                } catch (\Throwable $v) {
                    Log::error("⚠️ Gagal tandai voucher digunakan untuk order {$order->order_id}: " . $v->getMessage());
                }

                // 🔁 Proses ke provider sesuai sumber
                app(\App\Services\OrderProviderDispatcher::class)->dispatch($order);

                event(new PaymentStatusUpdated($order));
                event(new RealtimeTransaction($order));
                $notifier->paymentSuccess($order);
                break;

            /* =======================================================
             * ❌ STATUS: EXPIRED
             * ======================================================= */
            case 'EXPIRED':
                $order->update([
                    'payment_status' => 'EXPIRED',
                    'buy_status'     => 'Batal',
                ]);
                $notifier->paymentExpired($order);
                break;

            /* =======================================================
             * ❌ STATUS: FAILED
             * ======================================================= */
            case 'FAILED':
                $order->update([
                    'payment_status' => 'FAILED',
                    'buy_status'     => 'Batal',
                ]);
                break;

            default:
                return response()->json(['success' => false, 'message' => 'Unknown status'], 400);
        }

        return response()->json(['success' => true]);
    }

    private function isValidIp($ip): bool
    {
        return in_array($ip, $this->allowedIps);
    }
}
