<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Order;
use App\Models\Setting;
use App\Models\Deposit;

class NotificationService
{
    protected $fonnteToken;
    protected $frontUrl;
    protected $appName;
    protected $settings;

    public function __construct()
    {
        $this->settings = Setting::all()
            ->pluck('value', 'key')
            ->toArray(); // ⬅️ PENTING

        $this->fonnteToken = $this->settings['fonnte.token'] ?? null;
        $this->frontUrl = config('app.front_url');
        $this->appName = config('app.name', 'NVDSTORE');
    }

    public function getTemplateMap(): array
    {
        return [
            'menunggu' => 'notifikasi.pesan_menunggu_pembayaran',
            'berhasil' => 'notifikasi.pesan_pembayaran_berhasil',
            'expired'  => 'notifikasi.pesan_pembayaran_expired',
            'gagal'    => 'notifikasi.pesan_pembayaran_gagal',
            'sukses'   => 'notifikasi.pesan_pesanan_sukses',
        ];
    }

    private function isActive(string $key, bool $default = true): bool
    {
        if (!array_key_exists($key, $this->settings)) {
            return $default;
        }

        return filter_var(
            $this->settings[$key],
            FILTER_VALIDATE_BOOLEAN,
            FILTER_NULL_ON_FAILURE
        ) ?? $default;
    }


    private function isTemplateActive(string $key): bool
    {
        return (bool) ($this->settings[$key . '_active'] ?? true);
    }

    /* ===================================================
     *  KIRIM PESAN KE FONNTE
     * =================================================== */
    private function sendWhatsApp(string $target, string $message): void
    {
        if (empty($target) || empty($this->fonnteToken) || empty($message)) {
            return;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => $this->fonnteToken,
            ])->asForm()->post('https://api.fonnte.com/send', [
                'target'      => $target,
                'message'     => $message,
                'countryCode' => '0'

            ]);

            if (!$response->successful()) {
                Log::error("❌ Fonnte gagal: {$response->body()}");
            }
        } catch (\Throwable $e) {
            Log::error("❌ Error kirim WA ke {$target}: " . $e->getMessage());
        }
    }

    private function sendTelegram(string $message): void
    {

        if (!$this->isActive('notifikasi.admin_telegram_active')) {
            return;
        }
        $token = $this->settings['telegram.token'] ?? null;
        $chatId = $this->settings['telegram.chat_id'] ?? null;

        if (empty($token) || empty($chatId) || empty($message)) {
            return; // skip kalau belum dikonfigurasi
        }

        try {
            Http::post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $message,
                'parse_mode' => 'Markdown',
            ]);
        } catch (\Throwable $e) {
            Log::error('❌ Gagal kirim notifikasi Telegram: ' . $e->getMessage());
        }
    }


    /* ===================================================
     *  NOTIFIKASI UNTUK ADMIN
     * =================================================== */
    public function notifyAdmin(Order $order): void
    {

        if (!$this->isActive('notifikasi.admin_order_success_active')) {
            return;
        }
        // ✅ Hanya kirim jika pembayaran sudah PAID
        if (strtoupper($order->payment_status) !== 'PAID') {
            Log::info("⏩ Notifikasi admin dilewati (status {$order->payment_status}) untuk order {$order->order_id}");
            return;
        }

        // ✅ Cegah duplikat kirim (jika sudah dikirim di request sebelumnya)
        static $notifiedOrders = [];
        if (in_array($order->order_id, $notifiedOrders)) {
            Log::info("🔁 Notifikasi admin dilewati (sudah pernah dikirim) untuk order {$order->order_id}");
            return;
        }
        $notifiedOrders[] = $order->order_id;

        $adminNumber = $this->settings['notifikasi.admin_number'] ?? null;
        $template = $this->settings['notifikasi.pesan_admin_order'] ?? null;

        if (empty($template)) return;

        // Ambil input tujuan
        $destination = '';
        if (!empty($order->order_inputs)) {
            $inputs = is_array($order->order_inputs)
                ? $order->order_inputs
                : json_decode($order->order_inputs, true);

            if (is_array($inputs)) {
                foreach ($inputs as $label => $value) {
                    if (!empty($value)) {
                        $destination .= ucfirst(str_replace('_', ' ', $label)) . ': ' . $value . "\n";
                    }
                }
                $destination = trim($destination);
            }
        }

        // Ambil data user
        $userName  = $order->user?->name  ?? '-';
        $userEmail = $order->user?->email ?? '-';

        $tags = [
            '{{app_name}}'       => $this->appName,
            '{{order_id}}'       => $order->order_id,
            '{{games}}'          => $order->games,
            '{{product}}'        => $order->product,
            '{{nickname}}'       => $order->nickname ?? '',
            '{{destination}}'    => $destination,
            '{{payment_method}}' => $order->payment_name ?? '',
            '{{total_price}}'    => number_format($order->total_price ?? 0, 0, ',', '.'),
            '{{invoice_url}}'    => "{$this->frontUrl}/invoices/{$order->order_id}",
            '{{user_name}}'      => $userName,
            '{{user_email}}'     => $userEmail,
        ];

        $message = str_replace(array_keys($tags), array_values($tags), $template);

        // Kirim ke WhatsApp dan Telegram
        if (
            $this->isActive('notifikasi.admin_wa_active') &&
            !empty($adminNumber)
        ) {
            $this->sendWhatsApp($adminNumber, trim($message));
        }
        $this->sendTelegram($message);

        Log::info("✅ Notifikasi admin dikirim untuk order {$order->order_id}");
    }

    public function notifyAdminOrderFailed(Order $order): void
    {
        if (
            !$this->isActive('notifikasi.admin_wa_active') ||
            !$this->isActive('notifikasi.admin_order_failed_active')
        ) {
            return;
        }

        $adminNumber = $this->settings['notifikasi.admin_number'] ?? null;
        $template    = $this->settings['notifikasi.pesan_admin_order_gagal'] ?? null;

        if (empty($adminNumber) || empty($template)) {
            return;
        }

        // ===============================
        // PROVIDER INFO (INTI PERBAIKAN)
        // ===============================
        $providerInfo = [];

        if (!empty($order->provider)) {
            $providerInfo[] = "Provider : {$order->provider}";
        }

        if (!empty($order->df_rc)) {
            $providerInfo[] = "RC       : {$order->df_rc}";
        }

        if (!empty($order->df_message)) {
            $providerInfo[] = "Message  : {$order->df_message}";
        } elseif (!empty($order->serial_number)) {
            $providerInfo[] = "SN       : {$order->serial_number}";
        } else {
            $providerInfo[] = "Message  : Tidak ada keterangan dari provider";
        }

        $providerInfoText = implode("\n", $providerInfo);

        // ===============================
        // USER INFO
        // ===============================
        $userName  = $order->user?->name  ?? '-';
        $userEmail = $order->user?->email ?? '-';

        $tags = [
            '{{app_name}}'       => $this->appName,
            '{{order_id}}'       => $order->order_id,
            '{{games}}'          => $order->games,
            '{{product}}'        => $order->product,
            '{{payment_method}}' => $order->payment_name ?? $order->payment_method,
            '{{total_price}}'    => number_format($order->total_price ?? 0, 0, ',', '.'),
            '{{provider_info}}'  => $providerInfoText,
            '{{invoice_url}}'    => "{$this->frontUrl}/invoices/{$order->order_id}",
            '{{user_name}}'      => $userName,
            '{{user_email}}'     => $userEmail,
        ];

        $message = str_replace(array_keys($tags), array_values($tags), $template);

        $this->sendWhatsApp($adminNumber, trim($message));
        $this->sendTelegram($message);

        Log::warning("❌ Notifikasi ADMIN order gagal dikirim: {$order->order_id}");
    }

    /* ===================================================
     *  BANGUN PESAN DARI TEMPLATE
     * =================================================== */
    public function buildMessage(string $key, Order $order): string
    {
        // ===================================================
        // 1. GLOBAL SWITCH (SEMUA WA PEMBELI)
        // ===================================================
        if (!$this->isActive('notifikasi.buyer_wa_active')) {
            return '';
        }

        // ===================================================
        // 2. PER-TEMPLATE SWITCH
        // ===================================================
        if (!$this->isTemplateActive($key)) {
            return '';
        }

        // ===================================================
        // 3. AMBIL TEMPLATE
        // ===================================================
        $template = $this->settings[$key] ?? '';
        if (empty($template)) {
            return '';
        }

        // ===================================================
        // 4. AMBIL INPUT CUSTOM (DESTINATION)
        // ===================================================
        $destination = '';
        if (!empty($order->order_inputs)) {
            $inputs = is_array($order->order_inputs)
                ? $order->order_inputs
                : json_decode($order->order_inputs, true);

            if (is_array($inputs)) {
                foreach ($inputs as $label => $value) {
                    if (!empty($value)) {
                        $destination .= ucfirst(str_replace('_', ' ', $label)) . ': ' . $value . "\n";
                    }
                }
                $destination = trim($destination);
            }
        }

        // ===================================================
        // 5. SERIAL NUMBER / NOTE
        // ===================================================
        $snOrNote = $order->serial_number ?: ($order->df_message ?: '');

        // ===================================================
        // 6. TAG REPLACEMENT
        // ===================================================
        $tags = [
            '{{app_name}}'         => $this->appName,
            '{{order_id}}'         => $order->order_id,
            '{{games}}'            => $order->games,
            '{{product}}'          => $order->product,
            '{{nickname}}'         => $order->nickname ?? '',
            '{{whatsapp}}'         => $order->whatsapp ?? '',
            '{{payment_method}}'   => $order->payment_name ?? '',
            '{{final_price}}'      => number_format($order->price ?? 0, 0, ',', '.'),
            '{{discount_voucher}}' => ($order->discount_voucher ?? 0) > 0
                ? number_format($order->discount_voucher, 0, ',', '.')
                : '',
            '{{fee}}'              => ($order->fee ?? 0) > 0
                ? number_format($order->fee, 0, ',', '.')
                : '',
            '{{total_price}}'      => number_format($order->total_price ?? 0, 0, ',', '.'),
            '{{destination}}'      => $destination,
            '{{sn_or_note}}'       => trim($snOrNote),
            '{{invoice_url}}'      => "{$this->frontUrl}/invoices/{$order->order_id}",
        ];

        // ===================================================
        // 7. BUILD MESSAGE
        // ===================================================
        $message = str_replace(array_keys($tags), array_values($tags), $template);

        // hapus baris yang masih ada tag kosong
        $message = preg_replace('/^.*{{.*}}.*$/m', '', $message);

        // rapikan spasi berlebih
        $message = preg_replace("/\n{3,}/", "\n\n", $message);

        return trim($message);
    }


    /* ===================================================
     *  NOTIFIKASI UTAMA (SEMUA DARI TEMPLATE)
     * =================================================== */

    public function paymentWaiting(Order $order): void
    {

        if (!$this->isActive('notifikasi.buyer_wa_active')) return;

        $msg = $this->buildMessage('notifikasi.pesan_menunggu_pembayaran', $order);
        if ($msg) {
            $this->sendWhatsApp($order->whatsapp, $msg);
        }
    }

    public function paymentSuccess(Order $order): void
    {
        if (!$this->isActive('notifikasi.buyer_wa_active')) return;

        $msg = $this->buildMessage('notifikasi.pesan_pembayaran_berhasil', $order);
        if ($msg) {
            $this->sendWhatsApp($order->whatsapp, $msg);
        }
    }

    public function orderSuccess(Order $order): void
    {

        if (!$this->isActive('notifikasi.buyer_wa_active')) return;

        $msg = $this->buildMessage('notifikasi.pesan_pesanan_sukses', $order);
        if ($msg) {
            $this->sendWhatsApp($order->whatsapp, $msg);
        }
    }

    public function orderFailed(Order $order): void
    {
        // ⛔ Global WA buyer OFF
        if (!$this->isActive('notifikasi.buyer_wa_active')) {
            return;
        }

        // ⛔ Template order gagal OFF
        if (!$this->isTemplateActive('notifikasi.pesan_pembayaran_gagal')) {
            return;
        }

        // 🔹 Bangun pesan (dipakai untuk BUY STATUS GAGAL)
        $msg = $this->buildMessage('notifikasi.pesan_pembayaran_gagal', $order);

        if ($msg && !empty($order->whatsapp)) {
            $this->sendWhatsApp($order->whatsapp, $msg);
        }
    }

    public function paymentExpired(Order $order): void
    {
        $msg = $this->buildMessage('notifikasi.pesan_pembayaran_expired', $order);
        if ($msg) {
            $this->sendWhatsApp($order->whatsapp, $msg);
        }
    }

    /* ===================================================
     *  NOTIF SALDO DAN DEPOSIT
     * =================================================== */

    public function paidBySaldo(Order $order): void
    {
        if ($this->isActive('notifikasi.buyer_wa_active')) {
            $msg = $this->buildMessage('notifikasi.pesan_pembayaran_berhasil', $order);
            if ($msg) {
                $msg = str_replace(
                    ['Pembayaran Berhasil', 'Pembayaran berhasil'],
                    'Pembayaran Berhasil dengan Saldo',
                    $msg
                );
                $this->sendWhatsApp($order->whatsapp, $msg);
            }
        }

        $this->notifyAdmin($order);
    }

    public function buildDepositMessage(string $key, Deposit $deposit): string
    {
        if (!$this->isActive('notifikasi.buyer_wa_active')) return '';
        if (!$this->isTemplateActive($key)) return '';

        $template = $this->settings[$key] ?? '';
        if (empty($template)) return '';

        $tags = [
            '{{deposit_id}}'   => $deposit->invoice_number,
            '{{amount}}'       => number_format($deposit->amount ?? 0, 0, ',', '.'),
            '{{payment_method}}' => $deposit->payment_name ?? '-',
            '{{balance}}'      => number_format($deposit->user?->saldo ?? 0, 0, ',', '.'),
            '{{expired_at}}'   => optional($deposit->expired_at)->format('d-m-Y H:i'),
            '{{invoice_url}}'  => "{$this->frontUrl}/deposit/{$deposit->invoice_number}",
            '{{app_name}}'     => $this->appName,
        ];

        $message = str_replace(array_keys($tags), array_values($tags), $template);

        return trim($message);
    }

    public function depositPending(Deposit $deposit): void
    {
        if (empty($deposit->user?->phone_number)) return;

        $msg = $this->buildDepositMessage('notifikasi.deposit_pending', $deposit);

        if ($msg) {
            $this->sendWhatsApp($deposit->user->phone_number, $msg);
        }
    }

    public function depositSuccess(Deposit $deposit): void
    {
        if (empty($deposit->user?->phone_number)) return;

        $msg = $this->buildDepositMessage('notifikasi.deposit_success', $deposit);

        if ($msg) {
            $this->sendWhatsApp($deposit->user->phone_number, $msg);
        }
    }

    public function depositExpired(Deposit $deposit): void
    {
        if (empty($deposit->user?->phone_number)) return;

        $msg = $this->buildDepositMessage('notifikasi.deposit_expired', $deposit);

        if ($msg) {
            $this->sendWhatsApp($deposit->user->phone_number, $msg);
        }
    }

    public function sendOtp(string $phoneNumber, string $otp): bool
    {
        if (empty($phoneNumber) || empty($this->fonnteToken)) {
            return false;
        }

        $message = "🔐 *Verifikasi Nomor WhatsApp*\n\n"
            . "Kode OTP kamu adalah: *{$otp}*\n\n"
            . "_Kode ini hanya berlaku selama 5 menit._";

        try {
            $response = Http::withHeaders([
                'Authorization' => $this->fonnteToken,
            ])->asForm()->post('https://api.fonnte.com/send', [
                'target'      => $phoneNumber,
                'message'     => $message,
                'countryCode' => '0'

            ]);

            if ($response->successful()) {
                Log::info("✅ OTP berhasil dikirim ke {$phoneNumber}");
                return true;
            }

            Log::error("❌ Gagal kirim OTP ke {$phoneNumber}: " . $response->body());
            return false;
        } catch (\Throwable $e) {
            Log::error("💥 Error kirim OTP ke {$phoneNumber}: " . $e->getMessage());
            return false;
        }
    }

    public function makeDummyOrder(string $phone): Order
    {
        $order = new Order();

        $order->order_id      = 'TEST-' . now()->format('His');
        $order->games         = 'TEST GAME';
        $order->product       = 'TEST PRODUCT';
        $order->nickname      = 'Tester';
        $order->order_inputs  = ['id' => '123456'];
        $order->whatsapp      = $phone;
        $order->payment_name  = 'TEST PAYMENT';
        $order->price         = 10000;
        $order->fee           = 320;
        $order->total_price   = 10320;
        $order->serial_number = 'TEST-SN';

        return $order;
    }

    public function testSend(string $templateKey, string $phone): string
    {
        $map = $this->getTemplateMap();

        if (!isset($map[$templateKey])) {
            return 'Template tidak valid';
        }

        $order = $this->makeDummyOrder($phone);

        $msg = $this->buildMessage($map[$templateKey], $order);

        if (empty($msg)) {
            return 'Template kosong / tidak aktif';
        }

        $this->sendWhatsApp($order->whatsapp, $msg);

        return 'Pesan WhatsApp berhasil dikirim';
    }

    public function buildAdminPreview(string $templateKey, Order $order): string
    {
        $template = $this->settings[$templateKey] ?? '';
        if (empty($template)) {
            return '';
        }

        $providerInfo = "Provider : DIGIFLAZZ\n"
            . "RC       : 44\n"
            . "Message  : Saldo tidak cukup (dummy)";

        $tags = [
            '{{app_name}}'       => $this->appName,
            '{{order_id}}'       => $order->order_id,
            '{{games}}'          => $order->games,
            '{{product}}'        => $order->product,
            '{{payment_method}}' => $order->payment_name,
            '{{total_price}}'    => number_format($order->total_price, 0, ',', '.'),
            '{{provider_info}}'  => $providerInfo,
            '{{invoice_url}}'    => "{$this->frontUrl}/invoices/{$order->order_id}",
            '{{user_name}}'      => 'Tester',
            '{{user_email}}'     => 'tester@mail.com',
        ];

        return trim(str_replace(
            array_keys($tags),
            array_values($tags),
            $template
        ));
    }
}
