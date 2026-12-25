<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PointLog;
use App\Models\SaldoLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PointService
{
    /**
     * Cek apakah fitur point aktif
     */
    public function isEnabled(): bool
    {
        return filter_var(
            Setting::getSetting('point.enabled', false),
            FILTER_VALIDATE_BOOLEAN
        );
    }

    /**
     * Berikan point setelah order sukses
     * Anti-duplikat: cek apakah order_id sudah pernah dapat point
     */
    public function earnPoints(Order $order): void
    {
        if (!$this->isEnabled()) {
            return;
        }

        // Hanya order yang punya user
        if (!$order->user_id) {
            return;
        }

        // Anti duplikat
        $alreadyEarned = PointLog::where('order_id', $order->order_id)
            ->where('type', 'earn')
            ->exists();

        if ($alreadyEarned) {
            Log::info("⚠️ [POINT] Order {$order->order_id} sudah pernah mendapat point, skip.");
            return;
        }

        $minTransaction = (int) Setting::getSetting('point.min_transaction', 1000);

        if ($minTransaction <= 0) {
            $minTransaction = 1000;
        }

        $totalPrice = (int) $order->total_price;

        // Hitung jumlah point: floor(total_price / min_transaction)
        $pointsEarned = (int) floor($totalPrice / $minTransaction);

        if ($pointsEarned <= 0) {
            return;
        }

        $user = User::find($order->user_id);
        if (!$user) {
            return;
        }

        DB::transaction(function () use ($user, $order, $pointsEarned) {
            $pointsBefore = (int) $user->points;
            $pointsAfter  = $pointsBefore + $pointsEarned;

            $user->update(['points' => $pointsAfter]);

            PointLog::create([
                'user_id'       => $user->id,
                'type'          => 'earn',
                'amount'        => $pointsEarned,
                'points_before' => $pointsBefore,
                'points_after'  => $pointsAfter,
                'description'   => "Point dari transaksi {$order->order_id}",
                'order_id'      => $order->order_id,
            ]);

            Log::info("✅ [POINT] User #{$user->id} mendapat {$pointsEarned} point dari order {$order->order_id}");
        });
    }

    /**
     * Tukar point menjadi saldo
     */
    public function redeemPoints(User $user, int $amount): array
    {
        if (!$this->isEnabled()) {
            return ['success' => false, 'message' => 'Fitur point sedang tidak aktif.'];
        }

        $minRedeem = (int) Setting::getSetting('point.min_redeem', 100);
        $valuePerPoint = (float) Setting::getSetting('point.value_per_point', 1);

        if ($amount < $minRedeem) {
            return ['success' => false, 'message' => "Minimal penukaran adalah {$minRedeem} point."];
        }

        return DB::transaction(function () use ($user, $amount, $valuePerPoint) {
            // Lock user row untuk konsistensi
            $user = User::lockForUpdate()->find($user->id);

            if ((int) $user->points < $amount) {
                return ['success' => false, 'message' => 'Point tidak mencukupi.'];
            }

            $pointsBefore = (int) $user->points;
            $pointsAfter  = $pointsBefore - $amount;

            $saldoAmount = (int) ceil($amount * $valuePerPoint);
            $saldoBefore = (int) $user->saldo;
            $saldoAfter  = $saldoBefore + $saldoAmount;

            // Update point & saldo
            $user->update([
                'points' => $pointsAfter,
                'saldo'  => $saldoAfter,
            ]);

            // Catat log point
            PointLog::create([
                'user_id'       => $user->id,
                'type'          => 'redeem',
                'amount'        => $amount,
                'points_before' => $pointsBefore,
                'points_after'  => $pointsAfter,
                'description'   => "Tukar {$amount} point → Rp " . number_format($saldoAmount, 0, ',', '.'),
                'order_id'      => null,
            ]);

            // Catat log saldo
            SaldoLog::create([
                'user_id'       => $user->id,
                'type'          => 'credit',
                'amount'        => $saldoAmount,
                'amount_before' => $saldoBefore,
                'amount_after'  => $saldoAfter,
                'description'   => "Penukaran {$amount} point ke saldo",
                'order_id'      => null,
            ]);

            Log::info("✅ [POINT] User #{$user->id} menukar {$amount} point → Rp {$saldoAmount}");

            return [
                'success'       => true,
                'message'       => "Berhasil menukar {$amount} point menjadi Rp " . number_format($saldoAmount, 0, ',', '.'),
                'points_used'   => $amount,
                'saldo_received' => $saldoAmount,
                'points_remaining' => $pointsAfter,
                'saldo_total'   => $saldoAfter,
            ];
        });
    }
}
