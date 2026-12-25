<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Models\ProductPromotion;
use App\Models\SaldoLog;
use App\Models\Voucher;
use App\Models\VoucherLog;
use App\Mail\OrderStatusUpdatedMail;
use App\Events\BuyStatusUpdated;
use App\Events\RealtimeTransaction;
use App\Services\NotificationService;
use App\Services\RefundService;
use App\Models\Product;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    // Simpan status lama sebelum disimpan
    protected string|null $oldBuyStatus = null;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $this->oldBuyStatus = $data['buy_status'] ?? null;
        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $order = $this->record;

        // ⛔ hanya order PAID yang boleh diproses lebih lanjut
        if ($order->payment_status !== 'PAID') {
            return;
        }

        $oldStatus = $this->oldBuyStatus;
        $newStatus = $order->buy_status;

        if ($oldStatus === $newStatus) {
            return;
        }

        // ======================================================
        // ✅ SUKSES
        // ======================================================
        if ($newStatus === 'Sukses') {

            if (empty($order->stock_deducted)) {
                try {
                    $quantity = $order->quantity ?? 1;

                    $promo = ProductPromotion::query()
                        ->where(function ($q) use ($order) {
                            if ($order->product_id) {
                                $q->where('product_id', $order->product_id);
                            } else {
                                $q->whereHas('product', function ($query) use ($order) {
                                    $query->where('title', 'LIKE', "%{$order->product}%");
                                });
                            }
                        })
                        ->active()
                        ->first();

                    if ($promo) {
                        if ($promo->hasStock($quantity)) {
                            $promo->increment('stock_usage', $quantity);
                        }
                    } else {
                        $product = $order->product_id ? Product::find($order->product_id) : null;
                        if ($product && $product->stock !== null) {
                            $product->increment('stock_usage', $quantity);
                        }
                    }

                    $order->updateQuietly(['stock_deducted' => true]);
                } catch (\Throwable $e) {
                    Log::error("❌ ERROR promo: " . $e->getMessage());
                }
            }

            // Voucher
            if (!empty($order->code_voucher)) {
                try {
                    $voucher = Voucher::where('code', $order->code_voucher)->first();
                    if ($voucher) {
                        if ($voucher->max_use !== null && $voucher->used < $voucher->max_use) {
                            $voucher->increment('used');
                        }

                        VoucherLog::create([
                            'user_id'      => $order->user_id,
                            'order_id'     => $order->id,
                            'voucher_code' => $order->code_voucher,
                            'discount'     => $order->discount_voucher ?? 0,
                            'description'  => "Voucher digunakan pada order {$order->order_id}",
                        ]);
                    }
                } catch (\Throwable $e) {
                    Log::error("❌ ERROR voucher: " . $e->getMessage());
                }
            }

            // Notifikasi + Email
            try {
                app(NotificationService::class)->orderSuccess($order);
            } catch (\Throwable $e) {
                Log::error("❌ Notifikasi gagal: " . $e->getMessage());
            }

            try {
                if ($order->user && $order->user->email) {
                    Mail::to($order->user->email)->send(new OrderStatusUpdatedMail($order));
                }
            } catch (\Throwable $e) {
                Log::error("❌ Email gagal: " . $e->getMessage());
            }

            event(new BuyStatusUpdated($order));
            event(new RealtimeTransaction($order));
        }

        // ======================================================
        // ❌ BATAL → REFUND (SALDO SAJA)
        // ======================================================
        if (
            $newStatus === 'Batal' &&
            $oldStatus !== 'Batal' &&
            $order->payment_method === 'saldo'
        ) {
            // 🔥 SATU PINTU REFUND
            app(RefundService::class)->refund(
                $order,
                'Refund manual oleh admin'
            );

            event(new BuyStatusUpdated($order));
            event(new RealtimeTransaction($order));
        }

        // ======================================================
        // ❌ GAGAL → TIDAK REFUND (SESUAI RULE)
        // ======================================================
        if ($newStatus === 'Gagal') {
            // Tidak melakukan refund
        }
    }
}
