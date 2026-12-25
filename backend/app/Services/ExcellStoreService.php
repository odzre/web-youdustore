<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class ExcellStoreService
{
    protected string $apiUrl = 'https://excellstore.id/api/';
    protected ?string $apiKey;
    protected string $callbackUrl;

    public function __construct()
    {
        $settings = Setting::all()->pluck('value', 'key')->toArray();
        $this->apiKey = $settings['excellstore.api_key'] ?? env('EXCELLSTORE_API_KEY');
        $this->callbackUrl = rtrim(env('APP_URL'), '/') . '/api/excellstore/callback';
    }


    public function process(Order $order): bool
    {
        if (!$this->apiKey) {
            $order->update([
                'buy_status' => 'Gagal',
                'df_message' => 'API Key ExcellStore belum diatur.',
            ]);
            return false;
        }

        try {
            $target = $order->id_games . (!empty($order->server_games) ? '|' . $order->server_games : '');

            $payload = [
                'api_key'    => $this->apiKey,
                'action'     => 'order',
                'service_id' => $order->code_product,
                'target'     => $target,
                'kontak'     => $order->whatsapp ?? '6280000000000',
                'PartnerID'  => $order->order_id,
            ];

            Log::info('📤 [EXCELLSTORE] Sending order', $payload);

            $response = Http::asForm()
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->post($this->apiUrl . 'orderv2', $payload);

            $json = $response->json();

            if (!$response->successful() || !($json['status'] ?? false)) {
                Log::error('❌ [EXCELLSTORE] Failed response', [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);

                $order->update([
                    'buy_status' => 'Gagal',
                    'df_message' => $json['msg'] ?? 'Gagal mengirim pesanan',
                ]);
                return false;
            }

            $data = $json['data'] ?? [];

            $order->update([
                'buy_status'    => 'Proses',
                'ref_id'        => $data['id'] ?? $order->order_id,
                'df_message'    => $json['msg'] ?? 'Pesanan dikirim ke ExcellStore',
                'serial_number' => $data['service_name'] ?? null,
            ]);

            Log::info(' [EXCELLSTORE] Order berhasil dikirim', $data);
            return true;
        } catch (\Throwable $e) {
            Log::error('⚠️ [EXCELLSTORE] Exception', [
                'error'    => $e->getMessage(),
                'order_id' => $order->order_id,
            ]);

            $order->update([
                'buy_status' => 'Gagal',
                'df_message' => 'Error ExcellStore: ' . $e->getMessage(),
            ]);

            return false;
        }
    }


    public function getBalance(): ?string
    {
        return Cache::remember('excellstore_balance', now()->addMinutes(5), function () {
            try {

                if (empty($this->apiKey)) {

                    return null;
                }

                $response = Http::asForm()
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->post($this->apiUrl . 'saldo', ['api_key' => $this->apiKey]);

                $data = $response->json();

                if ($response->successful() && ($data['status'] ?? false)) {
                    $balance = (float) $data['data'];
                    Log::info('💰 [EXCELLSTORE] Saldo berhasil diambil', ['balance' => $balance]);
                    return 'Rp ' . number_format($balance, 0, ',', '.');
                }

                Log::warning('⚠️ [EXCELLSTORE] Gagal ambil saldo', [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);

                return '❌ ' . ($data['msg'] ?? 'Gagal ambil saldo');
            } catch (\Throwable $e) {
                Log::error('❌ [EXCELLSTORE] Exception saat ambil saldo', [
                    'message' => $e->getMessage(),
                ]);
                return '❌ Error mengambil saldo';
            }
        });
    }
    /**
     * 🔍 Cek status order via API ExcellStore
     */
    public function checkStatus(Order $order): ?string
    {
        try {
            $response = Http::asForm()
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->post($this->apiUrl . 'status', [
                    'api_key'  => $this->apiKey,
                    'action'   => 'status',
                    'order_id' => $order->ref_id ?? $order->order_id,
                ]);

            $json = $response->json();

            if (!($json['status'] ?? false)) {
                Log::warning("[EXCELLSTORE] Gagal cek status: {$json['msg']}");
                return $json['msg'] ?? 'Status gagal dicek';
            }

            $status = strtolower($json['data']['status'] ?? '');
            $mappedStatus = $this->mapStatus($status);

            $order->update([
                'buy_status'    => $mappedStatus,
                'serial_number' => $json['data']['keterangan'] ?? null,
                'df_message'    => $json['msg'] ?? 'Status diperbarui',
                'payment_status' => $mappedStatus === 'Sukses' ? 'PAID' : $order->payment_status,
            ]);

            Log::info("🔄 [EXCELLSTORE] Status diperbarui {$order->order_id} => {$mappedStatus}");
            return $mappedStatus;
        } catch (\Throwable $e) {
            Log::error('❌ [EXCELLSTORE] Error cek status', ['message' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * 🔁 Retry kirim ulang order ke ExcellStore (tanpa ubah order_id)
     */
    public function retry(Order $order): bool
    {
        if (!$this->apiKey) {
            $order->update([
                'buy_status' => 'Gagal',
                'df_message' => 'API Key ExcellStore belum diatur.',
            ]);
            return false;
        }

        try {
            $target = $order->id_games . (!empty($order->server_games) ? '|' . $order->server_games : '');

            $payload = [
                'api_key'    => $this->apiKey,
                'action'     => 'order',
                'service_id' => $order->code_product,
                'target'     => $target,
                'kontak'     => $order->whatsapp ?? '6280000000000',
                'PartnerID'  => $order->order_id,
            ];

            Log::info("🔁 [RETRY-EXCELLSTORE] Mengirim ulang order", $payload);

            $response = Http::asForm()
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->post($this->apiUrl . 'orderv2', $payload);

            $json = $response->json();

            if (!$response->successful() || !($json['status'] ?? false)) {
                Log::error('❌ [RETRY-EXCELLSTORE] Gagal kirim ulang', [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);

                $order->update([
                    'buy_status' => 'Gagal',
                    'df_message' => $json['msg'] ?? 'Retry gagal dikirim ke ExcellStore',
                ]);
                return false;
            }

            $data = $json['data'] ?? [];

            $order->update([
                'buy_status'    => 'Proses',
                'ref_id'        => $data['id'] ?? $order->ref_id,
                'df_message'    => $json['msg'] ?? 'Retry berhasil dikirim ke ExcellStore',
                'serial_number' => $data['service_name'] ?? null,
            ]);

            Log::info('✅ [RETRY-EXCELLSTORE] Order berhasil dikirim ulang', $data);
            return true;
        } catch (\Throwable $e) {
            Log::error('⚠️ [RETRY-EXCELLSTORE] Exception', [
                'error'    => $e->getMessage(),
                'order_id' => $order->order_id,
            ]);

            $order->update([
                'buy_status' => 'Gagal',
                'df_message' => 'Error retry ExcellStore: ' . $e->getMessage(),
            ]);

            return false;
        }
    }


    /**
     * 🧭 Map status ExcellStore ke sistem kamu
     */
    private function mapStatus(string $status): string
    {
        return match ($status) {
            'success'     => 'Sukses',
            'pending', 'processing' => 'Proses',
            'refund', 'cancel' => 'Batal',
            'failed'      => 'Gagal',
            default       => 'Unknown',
        };
    }
}
