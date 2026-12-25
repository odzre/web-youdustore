<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\GameAccount;
use Illuminate\Support\Facades\Log;

class AccountService
{
    public function process($order)
    {
        $product = Product::where('code', $order->code_product)->first();

        if (!$product) {
            return $this->handleFailed($order, 'Produk tidak ditemukan');
        }

        // 🔹 Kalau transaksi manual
        if ($product->type_transaction === 'manual') {
            $manualMessage = "Pesanan Anda sedang diproses manual oleh Admin.\n"
                . "Harap tunggu konfirmasi di WhatsApp.";

            $order->update([
                'serial_number' => $manualMessage,
                'buy_status'    => 'Proses',
                'df_message'    => 'Order akan diproses manual',
            ]);

            return;
        }

        // 🔹 Kalau transaksi otomatis (pakai stok akun)
        if ($product->type_transaction === 'otomatis') {
            $gameAccount = GameAccount::where('code_account', $order->code_product)
                ->where('stok', '>', 0)
                ->where('status', 'available')
                ->first();

            if (!$gameAccount) {
                $order->update([
                    'buy_status'     => 'Proses',
                    'serial_number'  => 'Stok akun tidak tersedia, hubungi admin!',
                    'df_message'     => 'Stok akun habis',
                ]);
                return;
            }

            // 🔹 Susun detail akun
            $credentials = "Berikut detail akun Anda:\n";
            $credentials .= "Email: {$gameAccount->email}\n";
            $credentials .= "Password: {$gameAccount->password}\n";

            if ($gameAccount->email_recovery) {
                $credentials .= "Email Recovery: {$gameAccount->email_recovery}\n";
            }
            if ($gameAccount->password_recovery) {
                $credentials .= "Password Recovery: {$gameAccount->password_recovery}\n";
            }
            if ($gameAccount->link_webmail) {
                $credentials .= "Webmail: {$gameAccount->link_webmail}\n";
            }
            if ($gameAccount->descriptions) {
                $credentials .= "Keterangan: {$gameAccount->descriptions}\n";
            }

            // 🔹 Update order
            $order->update([
                'serial_number' => 'Account delivered successfully',
                'buy_status'    => 'Sukses',
                'df_message'    => $credentials,
            ]);

            // 🔹 Kurangi stok akun
            $gameAccount->decrement('stok');
            if ($gameAccount->stok <= 0) {
                $gameAccount->update(['status' => 'sold']);
            }

            Log::info("Account delivered for order {$order->order_id}");
        }
    }

    private function handleFailed(Order $order, string $message)
    {
        $order->update([
            'buy_status' => 'Gagal',
            'df_message' => $message,
        ]);
    }
}
