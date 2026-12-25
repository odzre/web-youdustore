<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class TokovoucherService
{
    protected string $baseUrl = 'https://api.tokovoucher.net/';
    protected ?string $memberCode;
    protected ?string $secretKey;
    protected ?string $signatureDefault;

    public function __construct()
    {
        $settings = Setting::pluck('value', 'key');
        $this->memberCode = $settings['tokovoucher.member_code'] ?? env('TOKOVOUCHER_MEMBER_CODE');
        $this->secretKey  = $settings['tokovoucher.secret_key'] ?? env('TOKOVOUCHER_SECRET');
        $this->signatureDefault = $settings['tokovoucher.signature_default'] ?? env('TOKOVOUCHER_SIGNATURE_DEFAULT');
    }

    /**
     * 🔹 Kirim pesanan ke Tokovoucher
     */
    public function process(Order $order): bool
    {
        if (!$this->memberCode || !$this->secretKey) {
            $order->update([
                'buy_status' => 'Gagal',
                'df_message' => 'Konfigurasi Tokovoucher belum diatur.',
            ]);
            return false;
        }

        try {
            $signature = md5("{$this->memberCode}:{$this->secretKey}:{$order->order_id}");

            $payload = [
                'ref_id'      => $order->order_id,
                'produk'      => $order->code_product,
                'tujuan'      => $order->id_games ?? '',
                'server_id'   => $order->server_games ?? '',
                'member_code' => $this->memberCode,
                'signature'   => $signature,
            ];

            Log::info('📤 [TOKOVOUCHER] Sending order', $payload);

            $response = Http::timeout(30)->asJson()->post($this->baseUrl . 'v1/transaksi', $payload);
            $json = $response->json() ?? [];

            Log::info('📥 [TOKOVOUCHER] Response', $json);

               if (!$response->successful() || empty($json)) {
                $order->update([
                    'buy_status' => 'Gagal',
                    'df_message' => $json['error_msg'] ?? 'Tidak ada respon dari Tokovoucher',
                ]);
                return false;
            }

               if (isset($json['status']) && in_array(strtolower($json['status']), ['sukses', 'pending', 'gagal'])) {
                $status = strtolower($json['status']);
                $mapped = $this->mapStatus($status);

                $order->update([
                    'buy_status'    => $mapped,
                    'ref_id'        => $json['trx_id'] ?? $order->order_id,
                    'serial_number' => $json['sn'] ?? null,
                    'df_message'    => $json['message'] ?? ucfirst($mapped),
                ]);

                return true;
            }

            if (isset($json['status']) && $json['status'] == 0) {
                $order->update([
                    'buy_status' => 'Gagal',
                    'df_message' => $json['error_msg'] ?? 'Signature Invalid atau IP Not Allowed',
                ]);
                return false;
            }

            $order->update([
                'buy_status' => 'Gagal',
                'df_message' => $json['error_msg'] ?? 'Format respon Tokovoucher tidak dikenal',
            ]);
            return false;
        } catch (\Throwable $e) {
            Log::error('⚠️ [TOKOVOUCHER] Exception', ['error' => $e->getMessage()]);
            $order->update([
                'buy_status' => 'Gagal',
                'df_message' => 'Error Tokovoucher: ' . $e->getMessage(),
            ]);
            return false;
        }
    }
    public function getBalance(): ?string
    {
        return Cache::remember('tokovoucher_balance', now()->addMinutes(5), function () {
            try {

                if (empty($this->memberCode) || empty($this->signatureDefault)) {
                    return null;
                }

                $url = "{$this->baseUrl}member?member_code={$this->memberCode}&signature={$this->signatureDefault}";
                $response = Http::withOptions(['force_ip_resolve' => 'v4'])->get($url);
                $data = $response->json();


                      if (($data['status'] ?? false) && isset($data['data']['saldo'])) {
                    $balance = (float) $data['data']['saldo'];
                    Log::info('💰 [TOKOVOUCHER] Saldo berhasil diambil', ['balance' => $balance]);
                    return 'Rp ' . number_format($balance, 0, ',', '.');
                }

                Log::warning('⚠️ [TOKOVOUCHER] Gagal ambil saldo', [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);

                return '❌ ' . ($data['error_msg'] ?? 'Gagal ambil saldo.');
            } catch (\Throwable $e) {
                Log::error('❌ [TOKOVOUCHER] Exception saat ambil saldo', [
                    'message' => $e->getMessage(),
                ]);
                return '❌ Error mengambil saldo';
            }
        });
    }



    public function checkStatus(Order|string $order): array
    {
        $refId = $order instanceof Order ? $order->order_id : $order;
        try {
            $signature = md5("{$this->memberCode}:{$this->secretKey}:{$refId}");
            $payload = [
                'ref_id'      => $refId,
                'member_code' => $this->memberCode,
                'signature'   => $signature,
            ];

            $response = Http::timeout(30)->asJson()->post($this->baseUrl . 'v1/transaksi/status', $payload);
            $json = $response->json() ?? [];
            Log::info('🔍 [TOKOVOUCHER] Check Status Response', $json);

            if (!isset($json['status'])) {
                return ['success' => false, 'message' => 'Tidak ada status dalam respons.'];
            }

            $mapped = $this->mapStatus(strtolower($json['status']));
            $orderModel = $order instanceof Order ? $order : Order::where('order_id', $refId)->first();

            if ($orderModel) {
                $orderModel->update([
                    'buy_status'    => $mapped,
                    'serial_number' => $json['sn'] ?? $orderModel->serial_number,
                    'df_message'    => $json['message'] ?? $orderModel->df_message,
                ]);
            }

            return ['success' => true, 'status' => $mapped, 'data' => $json];
        } catch (\Throwable $e) {
            Log::error('❌ [TOKOVOUCHER] Gagal cek status', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * 🔁 Kirim ulang order
     */
    public function retry(Order $order): bool
    {
        Log::info("🔁 [TOKOVOUCHER] Retry order {$order->order_id}");
        return $this->process($order);
    }


    private function mapStatus(string $status): string
    {
        return match ($status) {
            'sukses'  => 'Sukses',
            'pending' => 'Proses',
            'gagal'   => 'Gagal',
            default   => 'Pending',
        };
    }
}
