<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Models\PaymentMethod;
use App\Services\TokopayService;
use App\Models\Setting;
use App\Services\DuitkuService;
use App\Services\PayManualService;
use App\Services\OdzreService;
use App\Services\OdzrePayService;
use App\Services\PayinService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class DepositController extends Controller
{

    public function index(Request $request)
    {
        $user = $request->user();

        $methods = PaymentMethod::where('is_deposit', true)
            ->orderBy('group')
            ->get()
            ->map(function ($m) {

                $image = $m->images
                    ? (str_starts_with($m->images, 'http')
                        ? $m->images
                        : asset('storage/' . ltrim($m->images, '/')))
                    : null;

                $qris = $m->manual_qris
                    ? (str_starts_with($m->manual_qris, 'http')
                        ? $m->manual_qris
                        : asset('storage/' . ltrim($m->manual_qris, '/')))
                    : null;

                return [
                    'id' => $m->id,
                    'images' => $image,
                    'name' => $m->name,
                    'code' => $m->code,
                    'group' => $m->group,
                    'type' => $m->type,
                    'fee' => $m->fee,
                    'fee_percent' => $m->fee_percent,
                    'minimum_amount' => $m->minimum_amount,
                    'maximum_amount' => $m->maximum_amount,
                    'provider' => $m->provider,
                    'account_name' => $m->account_name,
                    'account_number' => $m->account_number,
                    'manual_qris' => $qris,
                    'is_deposit' => $m->is_deposit,
                ];
            });

        $deposits = Deposit::where('user_id', $user->id)
            ->latest('id')
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data' => [
                'methods' => $methods,
                'deposits' => $deposits,
            ],
        ]);
    }


    public function store(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'method_code' => 'required|string',
        ]);

        $user = $request->user();

        if ($user && strcasecmp((string) $user->status, 'Active') !== 0) {
            return response()->json([
                'success'        => false,
                'code'           => 'ACCOUNT_SUSPENDED',
                'account_status' => $user->status,
                'message'        => 'Akun Anda sedang disuspend. Saldo dan transaksi tidak dapat digunakan. Hubungi admin.',
            ], 403);
        }

        if (empty($user->phone_number) || !preg_match('/^[0-9]{9,15}$/', $user->phone_number)) {
            return response()->json([
                'success' => false,
                'message' => 'Silakan lengkapi nomor WhatsApp yang valid sebelum melakukan deposit.',
            ], 403);
        }

        $activeDeposit = Deposit::where('user_id', $user->id)
            ->where('payment_status', 'UNPAID')
            ->where('expired_at', '>', now())
            ->first();

        if ($activeDeposit) {
            return response()->json([
                'success' => false,
                'message' => 'Kamu masih memiliki deposit yang belum dibayar.',
                'data' => [
                    'invoice' => $activeDeposit->invoice_number,
                    'expired_at' => $activeDeposit->expired_at,
                ],
            ], 403);
        }

        $method = PaymentMethod::where(function ($q) use ($request) {
            $q->where('code', $request->method_code)
                ->orWhereRaw('UPPER(REPLACE(name, " ", "_")) = ?', [strtoupper($request->method_code)]);
        })
            ->where('is_deposit', true)
            ->first();

        if (!$method) {
            return response()->json([
                'success' => false,
                'message' => 'Metode pembayaran tidak ditemukan atau tidak valid.',
            ], 400);
        }

        $prefix = Setting::where('key', 'general.order_prefix')->value('value') ?? 'NVD';
        $invoice = strtoupper($prefix) . 'DEPO' . now()->format('dmyHis') . rand(100, 999);

        $amount = (float) $request->amount;

        if (!is_null($method->minimum_amount) && $amount < $method->minimum_amount) {
            return response()->json([
                'success' => false,
                'message' => 'Minimal deposit Rp ' . number_format($method->minimum_amount, 0, ',', '.'),
            ], 400);
        }

        if (!is_null($method->maximum_amount) && $amount > $method->maximum_amount) {
            return response()->json([
                'success' => false,
                'message' => 'Maksimal deposit Rp ' . number_format($method->maximum_amount, 0, ',', '.'),
            ], 400);
        }

        $feeFlat = (float) ($method->fee ?? 0);
        $feePercent = (float) ($method->fee_percent ?? 0);

        $percentFee = floor(($feePercent * $amount) / 100);
        $feeTotal = $feeFlat + $percentFee;

        $total = $amount + $feeTotal;

        try {
            $response = null;

            switch ($method->provider) {

                case 'tokopay':
                    $response = app(TokopayService::class)->createTransaction(
                        orderId: $invoice,
                        final_price: $total,
                        channelCode: $method->code,
                        email: $user->email,
                        whatsapp: $user->phone_number,
                        productTitle: 'Deposit Saldo',
                        gameTitle: 'TOPUP_SALDO',
                        paymentName: $method->name
                    );
                    break;

                case 'duitku':

                    $fakeProduct = (object)[
                        'title' => 'Deposit Saldo'
                    ];

                    $response = app(DuitkuService::class)->createTransaction(
                        $method,
                        $invoice,
                        $fakeProduct,
                        (int) $total,
                        $user->email,
                        $user->phone_number
                    );

                    break;

                case 'gopay_merchant':
                    $response = app(OdzreService::class)->createGopayOrder(
                        $invoice,
                        (int) $total
                    );
                    break;

                case 'orderkouta':
                    $response = app(OdzreService::class)->createOrderkoutaOrder(
                        $invoice,
                        (int) $total
                    );
                    break;

                case 'payin':
                    $expiredMinutes = (int) (\App\Models\Setting::where('key', 'payin.expired_minutes')->value('value') ?? 30);
                    $response = app(PayinService::class)->createTransaction(
                        $invoice,
                        (int) $total,
                        $expiredMinutes
                    );
                    break;

                case 'genspay':
                    $genspayMethod = ($method->type === 'Crypto') ? 'usdt_bsc' : 'qris';
                    $response = app(\App\Services\GenspayService::class)->createTransaction(
                        $invoice,
                        (int) $total,
                        $genspayMethod
                    );
                    break;

                case 'odzre_pay':
                    $response = app(OdzrePayService::class)->createTransaction(
                        $invoice,
                        (int) $total,
                        $user->name ?? null,
                        $user->email,
                        $user->phone_number,
                        'Deposit saldo'
                    );
                    break;

                default:
                    $fakeOrder = new \App\Models\Order([
                        'invoice_number' => $invoice,
                        'user_id' => $user->id,
                        'amount' => $amount,
                        'total_price' => $total,
                    ]);

                    $response = app(PayManualService::class)->createTransaction($fakeOrder, $method);
                    break;
            }
        } catch (\Throwable $e) {
            Log::error("Deposit Error [{$method->provider}] - " . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat transaksi: ' . $e->getMessage(),
            ], 500);
        }

        if (empty($response) || !($response['success'] ?? false)) {
            return response()->json([
                'success' => false,
                'message' => $response['message'] ?? 'Transaksi gagal dibuat.',
            ], 400);
        }

        $data = $response['data'] ?? [];

        /**
         * 🔥 FIX DUITKU (QRIS / VA / URL)
         */
        $paymentCode =
            $data['qrString'] ??
            $data['vaNumber'] ??
            $data['paymentUrl'] ??
            $data['payment_code'] ??   // QR (URL gambar / qr_string) diprioritaskan
            $data['reference'] ??      // fallback terakhir
            null;

        $paymentDetails = [
            'account_name'   => $data['account_name'] ?? $method->account_name,
            'account_number' => $data['account_number'] ?? $method->account_number,
            'manual_qris'    => $data['manual_qris'] ?? $method->manual_qris,
            'pay_url'        => $data['paymentUrl'] ?? null,
            'payment_code'   => $paymentCode,
            'payment_guide'  => $data['payment_guide'] ?? null,
        ];

        $deposit = Deposit::create([
            'user_id' => $user->id,
            'payment_method_id' => $method->id,
            'invoice_number' => $invoice,
            'payment_name' => $data['paymentName'] ?? $method->name,
            'payment_method' => $method->code,
            'payment_code' => $paymentCode, // 🔥 FIX
            'payment_status' => 'UNPAID',
            'status_desc' => match ($method->provider) {
                'tokopay' => 'Menunggu pembayaran otomatis',
                'duitku'  => 'Menunggu pembayaran otomatis',
                'payin'   => 'Menunggu pembayaran otomatis',
                'genspay' => 'Menunggu pembayaran otomatis',
                'odzre_pay' => 'Menunggu pembayaran otomatis',
                default   => 'Menunggu pembayaran manual',
            },
            'amount' => $amount,
            'fee' => $feeTotal,
            'total_amount' => $total,
            'expired_at' => ($method->provider === 'genspay' && !empty($data['expired_time']))
                ? now()->setTimestamp((int) $data['expired_time'])
                : ($method->provider === 'odzre_pay' && !empty($data['expired_time'])
                    ? now()->setTimestamp((int) $data['expired_time'])
                    : now()->addMinutes(match ($method->provider) {
                        'tokopay'        => 60,
                        'duitku'         => 60,
                        'payin'          => (int)(\App\Models\Setting::where('key', 'payin.expired_minutes')->value('value') ?? 30),
                        'genspay'        => 60,
                        'odzre_pay'      => (int)(\App\Models\Setting::where('key', 'odzre_pay.expiry_minutes')->value('value') ?? 60),
                        'gopay_merchant' => (int)(\App\Models\Setting::where('key', 'gopay_merchant.expired_minutes')->value('value') ?? 30),
                        'orderkouta'     => (int)(\App\Models\Setting::where('key', 'orderkouta.expired_minutes')->value('value') ?? 30),
                        default          => 24 * 60,
                    })),
            'payment_instructions' => !empty($data['payment_guide'])
                ? [
                    [
                        'title' => 'Instruksi Pembayaran',
                        'steps' => is_array($data['payment_guide'])
                            ? $data['payment_guide']
                            : explode("\n", $data['payment_guide']),
                    ],
                ]
                : (!empty($data['instructions'])
                    ? (is_string($data['instructions'])
                        ? (json_decode($data['instructions'], true)
                            ?: [['title' => 'Instruksi Pembayaran', 'steps' => [$data['instructions']]]])
                        : $data['instructions'])
                    : []),
        ]);

        app(\App\Services\NotificationService::class)
            ->depositPending($deposit);

        Log::info("Deposit baru dibuat: {$invoice} oleh user {$user->id}");

        return response()->json([
            'success' => true,
            'message' => 'Deposit berhasil dibuat.',
            'data' => [
                'deposit' => $deposit,
                'payment' => $paymentDetails,
                'redirect_url' => config('app.front_url') . "/deposit/{$invoice}",
            ],
        ]);
    }

    public function show($invoice, Request $request)
    {
        $deposit = Deposit::where('invoice_number', $invoice)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$deposit) {
            return response()->json([
                'success' => false,
                'message' => 'Deposit tidak ditemukan.',
            ], 404);
        }

        $method = PaymentMethod::find($deposit->payment_method_id);

        $payment = [
            'account_name'   => $method->account_name,
            'account_number' => $method->account_number,
            'manual_qris'    => $method->manual_qris
                ? (str_starts_with($method->manual_qris, 'http')
                    ? $method->manual_qris
                    : asset('storage/' . ltrim($method->manual_qris, '/')))
                : null,
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'deposit' => $deposit,
                'payment' => $payment,
            ],
        ]);
    }

    public function cancel($invoice, Request $request)
    {
        $deposit = Deposit::where('invoice_number', $invoice)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$deposit) {
            return response()->json([
                'success' => false,
                'message' => 'Deposit tidak ditemukan.',
            ], 404);
        }

        // ❌ hanya bisa cancel jika masih unpaid
        if ($deposit->payment_status !== 'UNPAID') {
            return response()->json([
                'success' => false,
                'message' => 'Deposit tidak bisa dibatalkan.',
            ], 400);
        }

        // ❌ kalau sudah expired
        if ($deposit->expired_at && $deposit->expired_at < now()) {
            return response()->json([
                'success' => false,
                'message' => 'Deposit sudah expired.',
            ], 400);
        }

        try {
            // ✅ update status saja (tanpa provider)
            $deposit->update([
                'payment_status' => 'FAILED',
                'status_desc' => 'Dibatalkan oleh user',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Deposit berhasil dibatalkan.',
            ]);
        } catch (\Throwable $e) {
            Log::error("Cancel Deposit Error: " . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal membatalkan deposit.',
            ], 500);
        }
    }
}
