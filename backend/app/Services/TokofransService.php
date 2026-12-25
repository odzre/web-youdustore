<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class TokofransService
{
    protected string $apiUrl = 'https://tokofrans.com/api/';
    protected ?string $apiKey;

    public function __construct()
    {
        $settings = Setting::all()->pluck('value', 'key')->toArray();
        $this->apiKey = $settings['tokofrans.api_key'] ?? env('TOKOFRANS_API_KEY');
    }

    /**
     * 🚀 Kirim order ke Tokofrans
     */
    public function process(Order $order): bool
    {
        if (!$this->apiKey) {
            $order->update([
                'buy_status' => 'Gagal',
                'df_message' => 'API Key Tokofrans belum diatur.',
            ]);
            return false;
        }

        try {
            $target = $order->id_games .
                (!empty($order->server_games) ? '|' . $order->server_games : '');

            $payload = [
                'api_key'    => $this->apiKey,
                'action'     => 'order',
                'service_id' => $order->code_product,
                'target'     => $target,
                'kontak'     => $order->whatsapp ?? '6280000000000',
                'PartnerID'  => $order->order_id,
            ];

            Log::info('📤 [TOKOFRANS] Sending order', $payload);

            $response = Http::asForm()
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->post($this->apiUrl . 'orderv2', $payload);

            $json = $response->json();

            if (!$response->successful() || !($json['status'] ?? false)) {
                Log::error('❌ [TOKOFRANS] Order failed', [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);

                $order->update([
                    'buy_status' => 'Gagal',
                    'df_message' => $json['msg'] ?? 'Gagal mengirim order ke Tokofrans',
                ]);
                return false;
            }

            $data = $json['data'] ?? [];

            $order->update([
                'buy_status'    => 'Proses',
                'ref_id'        => $data['id'] ?? $order->order_id,
                'serial_number' => $data['service_name'] ?? null,
                'df_message'    => $json['msg'] ?? 'Pesanan diproses Tokofrans',
            ]);

            Log::info('✅ [TOKOFRANS] Order success', $data);
            return true;
        } catch (\Throwable $e) {
            Log::error('⚠️ [TOKOFRANS] Exception', [
                'message'  => $e->getMessage(),
                'order_id' => $order->order_id,
            ]);

            $order->update([
                'buy_status' => 'Gagal',
                'df_message' => 'Error Tokofrans: ' . $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * 🔍 Cek status order Tokofrans
     */
    public function checkStatus(Order $order): ?string
    {
        try {
            $response = Http::asForm()->post($this->apiUrl . 'status', [
                'api_key'  => $this->apiKey,
                'action'   => 'status',
                'order_id' => $order->ref_id ?? $order->order_id,
            ]);

            $json = $response->json();

            if (!($json['status'] ?? false)) {
                Log::warning('[TOKOFRANS] Status check failed', $json);
                return null;
            }

            return $this->mapStatus(strtolower($json['data']['status'] ?? ''));
        } catch (\Throwable $e) {
            Log::error('[TOKOFRANS] Status exception', ['error' => $e->getMessage()]);
            return null;
        }
    }

    private function mapStatus(string $status): string
    {
        return match ($status) {
            'success' => 'Sukses',
            'pending', 'processing' => 'Proses',
            'refund', 'cancel' => 'Batal',
            default => 'Gagal',
        };
    }

    /**
     * 💰 Ambil saldo Tokofrans
     */
    public function getBalance(): ?string
    {
        return Cache::remember('tokofrans_balance', now()->addMinutes(5), function () {

            if (empty($this->apiKey)) {
                // Log::error('[TOKOFRANS] API Key belum diatur');
                return null;
            }

            try {
                $response = Http::asForm()
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->post($this->apiUrl . 'saldo', [
                        'api_key' => $this->apiKey,
                    ]);

                $json = $response->json();

                if ($response->successful() && ($json['status'] ?? false)) {

                    // REAL STRUCTURE: data[0].saldo
                    $balance = (float) ($json['data'][0]['saldo'] ?? 0);

                    Log::info('💰 [TOKOFRANS] Saldo berhasil diambil', [
                        'balance' => $balance,
                    ]);

                    return 'Rp ' . number_format($balance, 0, ',', '.');
                }

                Log::warning('⚠️ [TOKOFRANS] Gagal ambil saldo', [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);

                return '❌ ' . ($json['msg'] ?? 'Gagal mengambil saldo Tokofrans');
            } catch (\Throwable $e) {
                Log::error('❌ [TOKOFRANS] Exception saat ambil saldo', [
                    'message' => $e->getMessage(),
                ]);

                return '❌ Error mengambil saldo Tokofrans';
            }
        });
    }
}
