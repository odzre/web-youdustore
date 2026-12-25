<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use App\Models\Order;
use App\Services\DigiflazzService;
use App\Services\VipResellerService;
use App\Services\MoogoldService;
use App\Services\AccountService;
use App\Services\StockService;
use App\Services\TokofransService;
use App\Events\PaymentStatusUpdated;
use App\Events\RealtimeTransaction;

class PaydisiniCallbackController extends Controller
{
    private $apiKey;
    private $digiflazzApiUrl;
    private $digiflazzUsername;
    private $digiflazzApiKey;

    private $allowedIps = [
        '45.87.242.188',
    ];

    public function __construct()
    {
        $this->apiKey = config('services.paydisini.api_key');
        $this->digiflazzApiUrl = 'https://api.digiflazz.com/v1/transaction';
        $this->digiflazzUsername = config('services.digiflazz.username');
        $this->digiflazzApiKey = config('services.digiflazz.api_key');
    }

    public function handle(Request $request)
    {
        if (!$this->isValidIp($request->ip())) {
            Log::warning("Unauthorized Paydisini callback attempt from IP: " . $request->ip());
            return response()->json(['success' => false, 'message' => 'Unauthorized IP'], 403);
        }

        $data = $request->all();

        $key = $data['key'] ?? null;
        $payId = $data['pay_id'] ?? null;
        $uniqueCode = $data['unique_code'] ?? null;
        $status = $data['status'] ?? null;
        $signature = $data['signature'] ?? null;

        if (!$key || !$payId || !$uniqueCode || !$status || !$signature) {
            return response()->json(['success' => false, 'message' => 'Missing parameters'], 400);
        }

        // Validasi signature
        $expectedSignature = md5($this->apiKey . $uniqueCode . 'CallbackStatus');

        if ($signature !== $expectedSignature) {
            return response()->json(['success' => false, 'message' => 'Invalid signature'], 401);
        }

        // Temukan order berdasarkan unique_code (merchant ref)
        $order = Order::where('order_id', $uniqueCode)
            ->where('payment_status', 'UNPAID')
            ->first();

        if (!$order) {
            return response()->json(['success' => false, 'message' => "No order found: $uniqueCode"], 404);
        }

        switch (strtolower($status)) {
            case 'success':
                $order->update([
                    'payment_status' => 'PAID',
                    'buy_status' => 'Proses',
                ]);
                $this->processProviderTransaction($order);
                event(new PaymentStatusUpdated($order));
                event(new RealtimeTransaction($order));
                break;

            case 'canceled':
                $order->update([
                    'payment_status' => 'EXPIRED',
                    'buy_status' => 'Batal',
                ]);
                break;

            default:
                $order->update([
                    'payment_status' => 'FAILED',
                    'buy_status' => 'Batal',
                ]);
                break;
        }

        return response()->json(['success' => true]);
    }

    /**
     * Route order to the correct provider service.
     */
    private function processProviderTransaction(Order $order)
    {
        try {
            app(\App\Services\OrderProviderDispatcher::class)->dispatch($order);
        } catch (\Throwable $e) {
            Log::error("[PAYDISINI] Provider {$order->provider} error: {$e->getMessage()}");
            $order->update([
                'buy_status' => 'Gagal',
                'df_message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Validasi apakah IP berasal dari Tripay
     */
    private function isValidIp($ip)
    {
        return in_array($ip, $this->allowedIps);
    }
}
