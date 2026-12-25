<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class VipResellerService
{
    protected ?string $apiId;
    protected ?string $apiKey;

    public function __construct()
    {
        $settings = Setting::all()->pluck('value', 'key')->toArray();
        $this->apiId  = $settings['vipreseller.api_id'] ?? config('services.vipreseller.api_id');
        $this->apiKey = $settings['vipreseller.api_key'] ?? config('services.vipreseller.api_key');
    }

    /**
     * 🚀 Proses order ke VipReseller (tanpa blokir pending target)
     */
    public function process(Order $order): void
    {
        try {
            // 🔐 Pastikan konfigurasi API
            if (!$this->apiId || !$this->apiKey) {
                $this->handleFailed($order, 'API VipReseller belum dikonfigurasi.');
                return;
            }

            // 🎯 Validasi ID tujuan
            $target = trim($order->id_games ?? $order->target ?? '');
            if (empty($target)) {
                $this->handleFailed($order, 'ID tujuan (data_no) kosong.');
                return;
            }

            // 🚧 Tandai sedang diproses
            $order->update([
                'buy_status' => 'Proses',
                'df_message' => 'Mengirim ke VipReseller...',
            ]);

            // 📦 Siapkan payload sesuai dokumentasi resmi
            $payload = [
                'key'     => $this->apiKey,
                'sign'    => md5($this->apiId . $this->apiKey),
                'type'    => 'order',
                'service' => $order->code_product,
                'data_no' => $target,
            ];

            if (!empty($order->server_games)) {
                $payload['data_zone'] = $order->server_games;
            }

            if (!empty($order->order_inputs) && is_array($order->order_inputs)) {
                $values = array_values(array_filter($order->order_inputs, fn($v) => !empty($v)));
                if (!empty($values)) {
                    $payload['additional_data'] = implode('|', $values);
                }
            }

            // 🧾 Log debug untuk memudahkan tracing
            Log::info("📦 [VIPRESELLER] Payload Final [{$order->order_id}]", $payload);

            // 🌍 Pilih endpoint berdasarkan type
            $url = $order->type === 'Prepaid'
                ? 'https://vip-reseller.co.id/api/prepaid'
                : 'https://vip-reseller.co.id/api/game-feature';

            Log::info("📤 [VIPRESELLER] Request [{$order->order_id}]", $payload);

            // 🚀 Kirim request ke API
            $response = Http::asForm()->post($url, $payload);
            $data = $response->json() ?? [];

            Log::info("📥 [VIPRESELLER] Response [{$order->order_id}]", $data);

            // ✅ Handle hasil
            if ($response->successful() && ($data['result'] ?? false) === true) {
                $trxid = $data['data']['trxid'] ?? null;

                if ($trxid) {
                    $order->update([
                        'ref_id'     => $trxid,
                        'buy_status' => 'Proses',
                        'df_message' => 'Terkirim ke VipReseller',
                    ]);

                    Cache::put("vip:trx:{$trxid}", $order->id, now()->addHours(2));
                    Log::info("✅ [VIPRESELLER] Order terkirim [{$order->order_id}] trxid={$trxid}");
                } else {
                    $this->handleFailed($order, 'Gagal mendapatkan trxid dari VipReseller.');
                }
            } else {
                $msg = $data['message'] ?? 'Response gagal dari VipReseller.';
                $this->handleFailed($order, $msg);
            }
        } catch (\Throwable $e) {
            Log::error("❌ [VIPRESELLER] Exception [{$order->order_id}]: " . $e->getMessage());
            $this->handleFailed($order, 'Exception: ' . $e->getMessage());
        }
    }

    /**
     * 🔁 Update status gagal order
     */
    private function handleFailed(Order $order, string $message): void
    {
        $order->update([
            'buy_status' => 'Gagal',
            'df_message' => $message,
        ]);
    }

    /**
     * 💰 Ambil saldo akun VipReseller (cache 5 menit)
     */
    public function getBalance(): ?string
    {
        return Cache::remember('vipreseller_balance', now()->addMinutes(5), function () {
            try {
                if (empty($this->apiId) || empty($this->apiKey)) {
                    return null;
                }

                $sign = md5($this->apiId . $this->apiKey);
                $response = Http::asForm()->post('https://vip-reseller.co.id/api/profile', [
                    'key'  => $this->apiKey,
                    'sign' => $sign,
                ]);

                $data = $response->json();

                if ($response->successful() && ($data['result'] ?? false)) {
                    $saldo = $data['data']['balance'] ?? 0;
                    return 'Rp ' . number_format($saldo, 0, ',', '.');
                }

                Log::warning('⚠️ [VIPRESELLER] Balance warning', [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                    'json'   => $data,
                ]);

                return '❌ ' . ($data['message'] ?? 'Gagal ambil saldo');
            } catch (\Throwable $e) {
                Log::error('❌ [VIPRESELLER] Exception saat ambil saldo', [
                    'message' => $e->getMessage(),
                ]);
                return '❌ Error mengambil saldo';
            }
        });
    }
}
