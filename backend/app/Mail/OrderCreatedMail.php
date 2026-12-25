<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Models\Setting;

class OrderCreatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public $order;
    public $brandName;
    public $logoUrl;
    public $primaryColor;
    public $statusMessage;

    public function __construct($order)
    {
        $this->order = $order;

        $settings = Setting::pluck('value', 'key')->toArray();

        $this->brandName = $settings['general.title'] ?? config('app.name', 'NVDSTORE');
        $this->logoUrl = isset($settings['general.logo'])
            ? asset('storage/' . $settings['general.logo'])
            : asset('default-logo.png');
        $this->primaryColor = $settings['general.warna.3'] ?? '#00b96b';

        // 🔹 Pesan dinamis berdasarkan status pembayaran
        $this->statusMessage = match ($order->payment_status) {
            'UNPAID'  => 'Pesanan kamu telah berhasil dibuat dan menunggu pembayaran.',
            'EXPIRED' => 'Maaf, pesanan kamu sudah kadaluarsa karena belum dibayar tepat waktu.',
            default   => 'Status pesanan kamu telah diperbarui.',
        };
    }

    public function build()
    {
        return $this->subject('Pesanan Kamu di ' . $this->brandName)
            ->view('emails.order_created')
            ->with([
                'order' => $this->order,
                'brandName' => $this->brandName,
                'logoUrl' => $this->logoUrl,
                'primaryColor' => $this->primaryColor,
                'statusMessage' => $this->statusMessage,
            ]);
    }
}
