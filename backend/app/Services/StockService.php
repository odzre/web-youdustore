<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\Stock;
use App\Models\SaldoLog;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StockService
{
    /**
     * Process stock delivery for an order.
     * Called when product provider = 'stock'.
     * Supports quantity > 1 with partial delivery + auto refund.
     */
    public function process(Order $order): void
    {
        $product = Product::where('code', $order->code_product)->first();

        if (!$product) {
            $this->handleFailed($order, 'Produk tidak ditemukan');
            return;
        }

        $quantity = max(1, (int)($order->quantity ?? 1));

        if ($product->type_transaction === 'apps_premium') {
            $this->deliverAppsPremium($order, $product, $quantity);
        } elseif ($product->type_transaction === 'voucher') {
            $this->deliverVoucher($order, $product, $quantity);
        } else {
            // Fallback — proses manual
            $order->update([
                'serial_number' => "Pesanan Anda sedang diproses manual oleh Admin.\nHarap tunggu konfirmasi di WhatsApp.",
                'buy_status'    => 'Proses',
                'df_message'    => 'Order akan diproses manual (stock fallback)',
            ]);
        }
    }

    /**
     * Deliver Apps Premium stock (email/password/pin).
     * Supports multi-quantity with partial delivery.
     */
    private function deliverAppsPremium(Order $order, Product $product, int $quantity): void
    {
        $stocks = $this->claimMultipleStocks($product->id, 'apps_premium', $order->order_id, $quantity);

        if ($stocks === null || $stocks->isEmpty()) {
            $this->handleOutOfStock($order);
            return;
        }

        $deliveredCount = $stocks->count();

        // Format credentials for each account
        $allCredentials = [];
        foreach ($stocks as $i => $stock) {
            $cred = ($deliveredCount > 1 ? "Akun #" . ($i + 1) . ":\n" : "Berikut detail akun Anda:\n");
            $cred .= "Email: {$stock->email}\n";
            $cred .= "Password: {$stock->password}";

            if ($stock->pin) {
                $cred .= "\nPIN/Kode: {$stock->pin}";
            }

            $allCredentials[] = $cred;
        }

        $serialNumber = implode("\n---\n", $allCredentials);

        $order->update([
            'serial_number' => $serialNumber,
            'buy_status'    => 'Sukses',
            'df_message'    => "Stock Apps Premium delivered ({$deliveredCount}/{$quantity} item)",
        ]);

        Log::info("[STOCK] {$deliveredCount}/{$quantity} Apps Premium delivered for order {$order->order_id}");

        // Handle partial delivery — refund for undelivered items
        if ($deliveredCount < $quantity) {
            $this->handlePartialRefund($order, $quantity, $deliveredCount);
        }
    }

    /**
     * Deliver Voucher stock (voucher code).
     * Supports multi-quantity with partial delivery.
     */
    private function deliverVoucher(Order $order, Product $product, int $quantity): void
    {
        $stocks = $this->claimMultipleStocks($product->id, 'voucher', $order->order_id, $quantity);

        if ($stocks === null || $stocks->isEmpty()) {
            $this->handleOutOfStock($order);
            return;
        }

        $deliveredCount = $stocks->count();

        // Gabungkan semua voucher codes dengan newline
        $serialNumber = $stocks->pluck('voucher_code')->implode("\n");

        $order->update([
            'serial_number' => $serialNumber,
            'buy_status'    => 'Sukses',
            'df_message'    => "Voucher delivered ({$deliveredCount}/{$quantity} item)",
        ]);

        Log::info("[STOCK] {$deliveredCount}/{$quantity} voucher(s) delivered for order {$order->order_id}");

        // Handle partial delivery — refund for undelivered items
        if ($deliveredCount < $quantity) {
            $this->handlePartialRefund($order, $quantity, $deliveredCount);
        }
    }

    /**
     * Claim up to N available stocks atomically.
     * Returns whatever is available (partial delivery), or null if zero stock.
     */
    private function claimMultipleStocks(int $productId, string $type, string $orderId, int $quantity): ?Collection
    {
        return DB::transaction(function () use ($productId, $type, $orderId, $quantity) {
            $stocks = Stock::where('product_id', $productId)
                ->where('type', $type)
                ->where('status', 'available')
                ->lockForUpdate()
                ->limit($quantity)
                ->get();

            if ($stocks->isEmpty()) {
                return null;
            }

            foreach ($stocks as $stock) {
                $stock->update([
                    'status'   => 'sold',
                    'order_id' => $orderId,
                    'sold_at'  => now(),
                ]);
            }

            return $stocks;
        });
    }

    /**
     * Handle partial delivery — refund saldo for undelivered items.
     * Only auto-refunds if payment was via saldo.
     */
    private function handlePartialRefund(Order $order, int $requestedQty, int $deliveredQty): void
    {
        $undeliveredCount = $requestedQty - $deliveredQty;

        // Hitung harga per unit (price - discount promo)
        $unitPrice = ($order->price ?? 0) - ($order->discount_price ?? 0);
        $refundAmount = $unitPrice * $undeliveredCount;

        if ($refundAmount <= 0) {
            return;
        }

        Log::warning("[STOCK] Partial delivery for order {$order->order_id}: delivered {$deliveredQty}/{$requestedQty}, refund Rp {$refundAmount}");

        // Auto refund hanya untuk pembayaran saldo
        if ($order->payment_method === 'saldo') {
            $user = $order->user;

            if ($user) {
                DB::transaction(function () use ($order, $user, $refundAmount, $deliveredQty, $requestedQty) {
                    $before = $user->saldo;
                    $user->increment('saldo', $refundAmount);

                    SaldoLog::create([
                        'user_id'       => $user->id,
                        'order_id'      => $order->order_id,
                        'type'          => 'credit',
                        'amount'        => $refundAmount,
                        'amount_before' => $before,
                        'amount_after'  => $before + $refundAmount,
                        'description'   => "Refund partial: stok hanya tersedia {$deliveredQty}/{$requestedQty} item",
                    ]);
                });

                // Update total_price di order supaya akurat
                $order->update([
                    'total_price' => $order->total_price - $refundAmount,
                    'quantity'    => $deliveredQty,
                ]);

                Log::info("[STOCK] Partial refund Rp {$refundAmount} for order {$order->order_id} (saldo)");
            }
        } else {
            // Untuk pembayaran gateway — catat di df_message supaya admin tahu perlu refund manual
            $currentMessage = $order->df_message ?? '';
            $order->update([
                'df_message' => $currentMessage . " | PARTIAL: stok hanya {$deliveredQty}/{$requestedQty}, perlu refund manual Rp " . number_format($refundAmount, 0, ',', '.'),
                'quantity'   => $deliveredQty,
            ]);

            Log::warning("[STOCK] Partial delivery via gateway for order {$order->order_id}, admin manual refund needed: Rp {$refundAmount}");
        }
    }

    /**
     * Handle out of stock scenario.
     */
    private function handleOutOfStock(Order $order): void
    {
        $order->update([
            'buy_status'    => 'Gagal',
            'serial_number' => 'Stok tidak tersedia, hubungi admin untuk mendapatkan bantuan!',
            'df_message'    => 'Stok habis',
        ]);

        // Auto refund saldo jika payment saldo
        if ($order->payment_method === 'saldo') {
            app(RefundService::class)->refund($order, 'Refund otomatis: stok habis');
        }

        Log::warning("[STOCK] Out of stock for order {$order->order_id}");
    }

    /**
     * Handle generic failure.
     */
    private function handleFailed(Order $order, string $message): void
    {
        $order->update([
            'buy_status' => 'Gagal',
            'df_message' => $message,
        ]);
    }
}
