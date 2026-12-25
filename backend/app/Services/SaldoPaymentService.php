<?php

namespace App\Services;

use App\Models\User;
use App\Models\Order;
use App\Models\SaldoLog;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Api\VoucherController;
use App\Events\RealtimeTransaction;
use App\Jobs\SendOrderEmail;

class SaldoPaymentService
{
    public function process(
        $user,
        $orderId,
        $game,
        $product,
        $final_price,
        $fee,
        $discountVoucher,
        $voucher,
        $voucherCode,
        $profit,
        $id_game,
        $server_game,
        $nickname,
        $email,
        $whatsapp,
        $customInputs,
        $request,
        ?int $quantity = null
    ) {

        $userKey = 'user_transaction_' . $user->id;

        if (Cache::has($userKey)) {
            Log::warning("🚫 Spam transaksi saldo oleh {$user->name} [ID: {$user->id}]");
            return [
                'success' => false,
                'message' => 'Tunggu sebentar sebelum transaksi lagi.',
            ];
        }

        Cache::put($userKey, true, now()->addSeconds(30));
        DB::beginTransaction();

        try {
            $user = User::where('id', $user->id)->lockForUpdate()->first();

            // Pastikan user masih aktif setelah lock
            if (strtolower($user->status) !== 'active' && $user->status != 1) {
                DB::rollBack();
                Cache::forget($userKey);
                return [
                    'success' => false,
                    'message' => 'Akun Anda tidak aktif. Transaksi dibatalkan.',
                ];
            }

            $quantity = max((int) ($quantity ?? $request->input('quantity', 1)), 1);

            $final_price = (float) $final_price;
            $fee = (float) ($fee ?? 0);

            // ✅ Validasi saldo
            if ($final_price > $user->saldo) {
                DB::rollBack();
                Cache::forget($userKey);
                return [
                    'success' => false,
                    'message' => 'Saldo Anda tidak mencukupi untuk transaksi ini.',
                ];
            }

            $saldo_before = $user->saldo;
            $saldo_after  = $user->saldo - $final_price;

            $user->update(['saldo' => $saldo_after]);

            SaldoLog::create([
                'user_id'       => $user->id,
                'amount'        => $final_price,
                'amount_before' => $saldo_before,
                'amount_after'  => $saldo_after,
                'type'          => 'debit',
                'description'   => 'Pembayaran order saldo: ' . $orderId,
                'order_id'      => $orderId,
            ]);

            $order = Order::create([
                'user_id'          => $user->id,
                'order_id'         => $orderId,
                'games'            => $game->title,
                'product'          => $product->title,
                'quantity'         => $quantity,
                'type'             => $product->type,
                'code_product'     => $product->code,
                'id_games'         => $id_game,
                'server_games'     => $server_game,
                'nickname'         => $nickname,
                'email'            => $email,
                'whatsapp'         => $whatsapp,
                'price'            => $product->selling_price,
                'discount_price'   => ($product->promo_price !== null && $product->is_promo == true)
                    ? ($product->selling_price - $product->promo_price)
                    : 0,

                'discount_voucher' => $discountVoucher ?? 0,
                'code_voucher'     => $voucherCode ?? null,
                'voucher_id'       => $voucher->id ?? null,
                'profit'           => $profit,
                'fee'              => $fee,
                'total_price'      => $final_price,
                'payment_name'     => 'Saldo',
                'payment_method'   => 'saldo',
                'payment_code'     => 'saldo',
                'expired_time'     => now()->addMinutes(5)->timestamp,
                'payment_status'   => 'PAID',
                'buy_status'       => 'Proses',
                'provider'         => $product->provider ?? 'manual',
                'order_inputs'     => $customInputs ?: null,
            ]);

            VoucherController::markAsUsed($order, $request);

            DB::commit();
            Cache::forget($userKey);

            event(new RealtimeTransaction($order));
            event(new \App\Events\PaymentStatusUpdated($order));
            event(new \App\Events\BuyStatusUpdated($order));

            if (!empty($order->email)) {
                dispatch(new SendOrderEmail($order));
                Log::info("📧 Email OrderCreatedMail queued for {$order->email}");
            }

            return [
                'success' => true,
                'message' => 'Pesanan berhasil dibayar dengan saldo.',
                'order'   => $order,
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            Cache::forget($userKey);
            Log::error("💥 Error transaksi saldo: {$e->getMessage()}", [
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat memproses pesanan.',
                'error'   => $e->getMessage(),
            ];
        }
    }
}
