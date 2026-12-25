<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Order;
use App\Models\Setting;

class CheckBarbarTopupStatus extends Command
{
    protected $signature = 'order:check-barbartopup';
    protected $description = 'Check and update order status from BarbarTopup API';

    protected $barbarApiKey;
    protected $barbarStatusEndpoint;
    protected $fonnteToken;

    public function __construct()
    {
        parent::__construct();
        // Jangan akses DB di sini
    }

    public function handle()
    {
        $this->barbarApiKey = Setting::where('key', 'barbar.api_key')->value('value');
        $this->fonnteToken = Setting::where('key', 'fonnte.token')->value('value');
        $this->barbarStatusEndpoint = 'https://api.barbartopup.com/status';

        if (!$this->barbarApiKey) {
            $this->error('API Key untuk BarbarTopup tidak ditemukan.');
            return 1;
        }

        $orders = Order::where('provider', 'BarbarTopup')
            ->where('buy_status', 'Proses')
            ->whereNotNull('ref_id')
            ->get();

        foreach ($orders as $order) {
            try {
                $payload = [
                    'api_key'  => $this->barbarApiKey,
                    'order_id' => $order->ref_id,
                ];

                Log::info("Cek status BarbarTopup: {$order->order_id}", $payload);

                $response = Http::post($this->barbarStatusEndpoint, $payload);
                $data = $response->json();

                Log::info("Respon status BarbarTopup: {$order->order_id}", $data);

                if ($response->successful() && ($data['status'] ?? false) === true) {
                    $status = strtolower($data['data']['status'] ?? '');
                    $sn = $data['data']['keterangan'] ?? null;

                    switch ($status) {
                        case 'success':
                            $order->update([
                                'buy_status'     => 'Sukses',
                                'serial_number'  => $sn,
                                'df_message'     => 'Transaksi berhasil dari BarbarTopup',
                            ]);

                            $message = "*Pembelian Sukses*\n";
                            $message .= "No. Invoice: *{$order->order_id}*\n\n";
                            $message .= "=======================\n";
                            $message .= "*Detail Pembelian*\n\n";
                            $message .= "*Produk:* {$order->games}\n";
                            $message .= "*Item:* {$order->product}\n";
                            $message .= "*Harga:* Rp " . number_format($order->price, 0, ',', '.') . "\n";
                            $message .= "*Fee:* Rp " . number_format($order->fee, 0, ',', '.') . "\n";
                            $message .= "*Total Bayar:* Rp " . number_format($order->total_price, 0, ',', '.') . "\n";
                            $message .= "*Status:* Pembelian Sukses\n\n";
                            $message .= "=======================\n";
                            $message .= "*Invoice:*\n" . config('app.front_url') . "/invoices/{$order->order_id}\n\n";
                            $message .= "_Terima kasih_";

                            $this->sendWhatsAppNotification($order->whatsapp, $message);
                            break;

                        case 'cancel':
                        case 'refund':
                            $order->update([
                                'buy_status' => 'Gagal',
                                'df_message' => 'Transaksi dibatalkan atau refund oleh BarbarTopup',
                            ]);

                            $message = "*Pembelian Gagal / Refund*\n";
                            $message .= "No. Invoice: *{$order->order_id}*\n\n";
                            $message .= "Mohon hubungi admin untuk informasi lebih lanjut.";

                            $this->sendWhatsAppNotification($order->whatsapp, $message);
                            break;

                        default:
                            // status pending atau processing, tidak diubah
                            break;
                    }
                } else {
                    Log::warning("Gagal cek status order {$order->order_id}: " . ($data['msg'] ?? 'Tidak diketahui'));
                }
            } catch (\Exception $e) {
                Log::error("Error cek status order {$order->order_id}: " . $e->getMessage());
            }
        }

        $this->info('Selesai mengecek semua order BarbarTopup.');
        return 0;
    }

    private function sendWhatsAppNotification($phoneNumber, $message)
    {
        $url = 'https://api.fonnte.com/send';

        $response = Http::withHeaders([
            'Authorization' => $this->fonnteToken,
        ])->asForm()->post($url, [
            'target' => $phoneNumber,
            'message' => $message,
            'countryCode' => '62',
        ]);

        if (!$response->successful()) {
            Log::error("Gagal kirim notifikasi Fonnte ke $phoneNumber: " . $response->body());
        }
    }
}
