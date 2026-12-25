<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Models\Setting;

class OrderStatusUpdatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public $order;
    public $settings;
    public $logoUrl;
    public $brandName;
    public $primaryColor;

    public function __construct($order)
    {
        $this->order = $order;

        // Ambil semua setting dari database
        $settings = Setting::pluck('value', 'key')->toArray();

        // 🔹 Brand Name
        $this->brandName = $settings['general.title'] ?? config('app.name', 'NVDSTORE');

        // 🔹 Logo URL
        $this->logoUrl = isset($settings['general.logo'])
            ? asset('storage/' . $settings['general.logo'])
            : asset('default-logo.png');

        // 🔹 Warna utama
        $this->primaryColor = $settings['general.warna.1'] ?? '#00b96b';

        // 🔹 Simpan untuk dipakai di view
        $this->settings = $settings;
    }

    public function build()
    {
        return $this->subject('Status Pembelian Kamu di ' . $this->brandName)
            ->view('emails.order_status')
            ->with([
                'order'        => $this->order,
                'logoUrl'      => $this->logoUrl,
                'brandName'    => $this->brandName,
                'primaryColor' => $this->primaryColor,
            ]);
    }
}
