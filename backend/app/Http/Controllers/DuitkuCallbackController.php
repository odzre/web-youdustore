<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
use App\Services\TokovoucherService;
use App\Services\TokofransService;
use App\Services\StockService;
use App\Http\Controllers\Api\VoucherController;

class DuitkuCallbackController extends Controller
{
    private $merchantCode;
    private $merchantKey;

    public function __construct()
    {
        $settings = Setting::pluck('value', 'key');
        $this->merchantCode = $settings['duitku.merchant'] ?? null;
        $this->merchantKey  = $settings['duitku.apikey'] ?? null;
    }

    public function handle(Request $request)
    {
        Log::info('📩 [DUITKU CALLBACK]', $request->all());

        $orderId           = $request->input('merchantOrderId');
        $statusCode        = $request->input('resultCode');
        $receivedSignature = $request->input('signature');
        $amount            = $request->input('amount');

        if (!$orderId || !$statusCode || !$amount || !$receivedSignature) {
            return response('Data callback tidak lengkap', 400);
        }

        // ✅ VALIDASI SIGNATURE
        $calculatedSignature = md5(
            $this->merchantCode . $amount . $orderId . $this->merchantKey
        );

        if (strtolower($receivedSignature) !== strtolower($calculatedSignature)) {
            Log::warning("🚫 Signature tidak valid", [
                'expected' => $calculatedSignature,
                'got' => $receivedSignature,
            ]);
            return response('Signature tidak valid', 401);
        }

        $notifier = app(NotificationService::class);

        // ============================================================
        // 🔍 DETEKSI DEPOSIT ATAU ORDER
        // ============================================================
        $deposit = Deposit::where('invoice_number', $orderId)->first();
        $order   = !$deposit ? Order::where('order_id', $orderId)->first() : null;

        if (!$deposit && !$order) {
            Log::warning("⚠️ [DUITKU] Tidak ditemukan: {$orderId}");
            return response('Data tidak ditemukan', 404);
        }

        // ============================================================
        // 💰 HANDLE DEPOSIT
        // ============================================================
        if ($deposit) {

            DB::transaction(function () use ($deposit, $statusCode, $notifier) {

                $deposit->refresh();

                if (in_array($deposit->payment_status, ['PAID', 'SUCCESS'])) {
                    return;
                }

                switch ($statusCode) {

                    case '00': // SUCCESS
                        $deposit->update([
                            'payment_status' => 'PAID',
                            'status_desc' => 'Pembayaran berhasil melalui Duitku',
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
                                'description'   => 'Deposit Saldo',
                                'order_id'      => $deposit->invoice_number,
                            ]);
                        }

                        $notifier->depositSuccess($deposit);
                        event(new DepositStatusUpdated($deposit));
                        break;

                    case '01': // FAILED
                        $deposit->update([
                            'payment_status' => 'FAILED',
                            'status_desc' => 'Pembayaran gagal',
                        ]);
                        break;

                    case '02': // EXPIRED
                        $deposit->update([
                            'payment_status' => 'EXPIRED',
                            'status_desc' => 'Pembayaran kadaluarsa',
                        ]);

                        $notifier->depositExpired($deposit);

                        break;

                    default:
                        return;
                }
            });

            return response("OK", 200);
        }

        // ============================================================
        // 🎮 HANDLE ORDER (TIDAK DIUBAH)
        // ============================================================
        DB::transaction(function () use ($orderId, $statusCode, $amount, $request, $notifier) {

            $order = Order::where('order_id', $orderId)
                ->lockForUpdate()
                ->first();

            if (!$order) {
                abort(404, 'Order tidak ditemukan');
            }

            if (in_array($order->payment_status, ['PAID', 'SUCCESS'])) {
                return;
            }

            switch ($statusCode) {

                case '00': // SUCCESS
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

                    if (
                        !empty($order->voucher_id)
                        && $order->discount_voucher > 0
                    ) {
                        VoucherController::markAsUsed($order, $request);
                        Log::info("🎟️ Voucher digunakan untuk order {$order->order_id}");
                    }

                    app(\App\Services\OrderProviderDispatcher::class)->dispatch($order);

                    event(new PaymentStatusUpdated($order));
                    event(new RealtimeTransaction($order));
                    $notifier->paymentSuccess($order);

                    break;

                case '01': // FAILED
                    $order->update([
                        'payment_status' => 'FAILED',
                        'buy_status'     => 'Batal',
                    ]);
                    break;

                case '02': // EXPIRED
                    $order->update([
                        'payment_status' => 'EXPIRED',
                        'buy_status'     => 'Batal',
                    ]);
                    $notifier->paymentExpired($order);
                    break;

                default:
                    abort(400, 'Status tidak dikenal');
            }
        });

        return response("📤 Callback berhasil {$orderId}", 200);
    }
}
