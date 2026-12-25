<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use App\Services\NotificationService;

class DigiflazzService
{
    protected ?string $username;
    protected ?string $apiKey;
    protected string $apiUrl;

    public function __construct()
    {
        $settings = Setting::all()->pluck('value', 'key')->toArray();
        $this->apiUrl   = 'https://api.digiflazz.com/v1/transaction';
        $this->username = $settings['digi.username'] ?? config('services.digiflazz.username');
        $this->apiKey   = $settings['digi.apikey'] ?? config('services.digiflazz.apikey');
    }

    /**
     * 🚀 Kirim order ke Digiflazz — mendukung quantity multiple dan retry per-ref_id
     */
    public function process(Order $order): void
    {
        try {

            $quantity = max(1, (int)($order->quantity ?? 1));
            $refList = [];

            for ($i = 1; $i <= $quantity; $i++) {

                $baseRef = $order->order_id . ($quantity > 1 ? "-Q{$i}" : "");
                $ref_id  = $baseRef;

                $order->update([
                    'ref_id' => $ref_id
                ]);

                $sign = md5($this->username . $this->apiKey . $ref_id);

                $payload = [
                    'username'       => $this->username,
                    'buyer_sku_code' => $order->code_product,
                    'customer_no'    => trim($order->id_games . $order->server_games),
                    'ref_id'         => $ref_id,
                    'sign'           => $sign,
                    'testing'        => false,
                ];

                $response = Http::post($this->apiUrl, $payload);
                $result   = $response->json();

                Log::info("📤 [DIGIFLAZZ] Kirim order ({$ref_id})", [
                    'payload' => $payload,
                    'result'  => $result,
                ]);

                $refList[] = $ref_id;

                if (!$response->successful() || !isset($result['data'])) {
                    $msg = $result['data']['message'] ?? 'Response Digiflazz tidak valid';

                    // Deteksi saldo habis dari message
                    if (str_contains(strtolower($msg), 'saldo tidak mencukupi') || str_contains(strtolower($msg), 'insufficient')) {
                        $this->handleInsufficientBalance($order, $msg);
                    } else {
                        $this->handleFailed($order, $msg);
                    }

                    continue;
                }

                $data   = $result['data'];
                $status = $data['status'] ?? null;
                $rc     = $data['rc'] ?? null;

                /**
                 * =====================================
                 * STATUS MAPPING DIGIFLAZZ
                 * =====================================
                 */

                if ($status === 'Sukses') {

                    $order->update([
                        'buy_status'    => 'Sukses',
                        'serial_number' => $data['sn'] ?? null,
                        'df_message'    => $data['message'] ?? 'Transaksi sukses',
                    ]);

                    Log::info("✅ [DIGIFLAZZ] Order sukses", [
                        'ref_id' => $ref_id
                    ]);
                } elseif ($status === 'Pending') {

                    $order->update([
                        'buy_status' => 'Pending',
                        'df_message' => $data['message'] ?? 'Menunggu proses Digiflazz',
                    ]);

                    Log::info("⏳ [DIGIFLAZZ] Order pending", [
                        'ref_id' => $ref_id
                    ]);
                } elseif ($status === 'Gagal') {

                    // RC 44 = Saldo tidak mencukupi → Pending untuk auto-retry
                    if ($rc === '44') {
                        $this->handleInsufficientBalance($order, $data['message'] ?? 'Saldo Digiflazz tidak mencukupi');
                        Log::warning("⏳ [DIGIFLAZZ] Saldo habis, order pending untuk retry", [
                            'ref_id' => $ref_id, 'rc' => $rc
                        ]);
                        continue;
                    }

                    $this->handleFailed(
                        $order,
                        $data['message'] ?? 'Provider gagal'
                    );

                    Log::warning("❌ [DIGIFLAZZ] Order gagal", [
                        'ref_id' => $ref_id,
                        'rc'     => $rc
                    ]);

                    continue;
                } else {

                    /**
                     * fallback jika status aneh
                     */

                    // RC 44 = Saldo habis → Pending untuk auto-retry
                    if ($rc === '44') {
                        $this->handleInsufficientBalance($order, $data['message'] ?? 'Saldo Digiflazz tidak mencukupi');
                        continue;
                    }

                    if (in_array($rc, ['68', '42', '43', '55', '62', '66'])) {

                        $this->handleFailed(
                            $order,
                            $data['message'] ?? 'Digiflazz gagal'
                        );

                        continue;
                    }

                    $order->update([
                        'buy_status' => 'Proses',
                        'df_message' => $data['message'] ?? 'Menunggu callback Digiflazz',
                    ]);
                }

                if ($i < $quantity) {
                    sleep(1);
                }
            }

            /**
             * Update ringkasan ref_id
             */

            if ($order->buy_status !== 'Gagal' && !str_contains($order->df_message ?? '', '[SALDO HABIS]')) {

                $order->update([
                    'df_message' => 'Terkirim ke Digiflazz (' . implode(', ', $refList) . ')'
                ]);
            }
        } catch (\Throwable $e) {

            Log::error("❌ [DIGIFLAZZ] Exception {$order->order_id}", [
                'error' => $e->getMessage()
            ]);

            $this->handleFailed(
                $order,
                'Exception: ' . $e->getMessage()
            );
        }
    }
    /**
     * 💰 Ambil saldo akun Digiflazz
     */
    public function getBalance(): ?string
    {
        try {
            if (empty($this->username) || empty($this->apiKey)) {
                return null;
            }

            // Pastikan folder cache tidak error (biar aman)
            if (!is_dir(storage_path('framework/cache/data'))) {
                @mkdir(storage_path('framework/cache/data'), 0775, true);
            }

            $signature = md5($this->username . $this->apiKey . 'depo');

            $response = Http::post('https://api.digiflazz.com/v1/cek-saldo', [
                'cmd'      => 'deposit',
                'username' => $this->username,
                'sign'     => $signature,
            ]);

            $data = $response->json() ?? [];

            if ($response->successful() && isset($data['data']['deposit'])) {
                $saldo = $data['data']['deposit'];
                return 'Rp ' . number_format($saldo, 0, ',', '.');
            }

            Log::warning('⚠️ [DIGIFLAZZ] Balance warning', [
                'status' => $response->status(),
                'body'   => $response->body(),
                'json'   => $data,
            ]);

            return '❌ ' . ($data['data']['message'] ?? 'Gagal ambil saldo');
        } catch (\Throwable $e) {

            Log::error('❌ [DIGIFLAZZ] Exception saat ambil saldo', [
                'message' => $e->getMessage(),
            ]);

            return '❌ Error mengambil saldo';
        }
    }


    /**
     * ⚠️ Tandai order gagal
     */
    private function handleFailed(Order $order, string $message): void
    {
        $order->update([
            'buy_status' => 'Gagal',
            'df_message' => $message,
        ]);

        // 🔔 LOG (INI AKAN MUNCUL)
        Log::warning('🔔 ADMIN NOTIF TRIGGERED (DIGIFLAZZ DIRECT FAIL)', [
            'order_id' => $order->order_id,
            'message'  => $message,
        ]);

        // 🔔 NOTIF ADMIN LANGSUNG
        app(NotificationService::class)->notifyAdminOrderFailed($order);
    }

    /**
     * ⏳ Saldo tidak mencukupi → set Pending untuk auto-retry
     */
    private function handleInsufficientBalance(Order $order, string $message): void
    {
        $order->update([
            'buy_status' => 'Pending',
            'df_message' => '[SALDO HABIS] ' . $message . ' — akan otomatis retry saat saldo terisi.',
        ]);

        Log::warning('⏳ [DIGIFLAZZ] Order pending (saldo habis)', [
            'order_id' => $order->order_id,
            'message'  => $message,
        ]);

        // Notif admin bahwa saldo habis
        app(NotificationService::class)->notifyAdminOrderFailed($order);
    }
}
