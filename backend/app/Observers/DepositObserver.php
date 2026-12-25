<?php

namespace App\Observers;

use App\Models\Deposit;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Outerweb\Settings\Models\Setting;

class DepositObserver
{
    /**
     * Saat deposit di-update (misal payment_status berubah ke PAID),
     * cek total deposit user dan upgrade role otomatis.
     */
    public function updated(Deposit $deposit): void
    {
        // Hanya proses jika payment_status baru saja berubah ke PAID
        if (
            $deposit->wasChanged('payment_status') &&
            strtoupper($deposit->payment_status) === 'PAID'
        ) {
            $this->checkAndUpgradeRole($deposit->user_id);
        }
    }

    /**
     * Cek total deposit user dan upgrade role jika memenuhi syarat.
     * Urutan pengecekan: reseller > platinum > gold (tertinggi dulu).
     */
    private function checkAndUpgradeRole(int $userId): void
    {
        $user = User::find($userId);
        if (!$user || $user->role === 'admin') {
            return; // Admin tidak perlu di-upgrade
        }

        // Hitung total deposit PAID
        $totalDeposit = Deposit::where('user_id', $userId)
            ->where('payment_status', 'PAID')
            ->sum('amount');

        // Ambil settings
        $resellerEnabled = (bool) Setting::where('key', 'reseller.auto_role_reseller_enabled')->value('value');
        $resellerMin = (float) (Setting::where('key', 'reseller.auto_role_reseller_min_deposit')->value('value') ?? 0);

        $platinumEnabled = (bool) Setting::where('key', 'reseller.auto_role_platinum_enabled')->value('value');
        $platinumMin = (float) (Setting::where('key', 'reseller.auto_role_platinum_min_deposit')->value('value') ?? 0);

        $goldEnabled = (bool) Setting::where('key', 'reseller.auto_role_gold_enabled')->value('value');
        $goldMin = (float) (Setting::where('key', 'reseller.auto_role_gold_min_deposit')->value('value') ?? 0);

        // Prioritas: reseller > platinum > gold
        $newRole = null;

        if ($resellerEnabled && $resellerMin > 0 && $totalDeposit >= $resellerMin) {
            $newRole = 'reseller';
        } elseif ($platinumEnabled && $platinumMin > 0 && $totalDeposit >= $platinumMin) {
            $newRole = 'platinum';
        } elseif ($goldEnabled && $goldMin > 0 && $totalDeposit >= $goldMin) {
            $newRole = 'gold';
        }

        // Upgrade hanya jika role baru lebih tinggi
        if ($newRole && $this->isHigherRole($newRole, $user->role)) {
            $oldRole = $user->role;
            $user->update(['role' => $newRole]);

            Log::info("🔄 [AUTO ROLE] User #{$userId} ({$user->email}) upgraded: {$oldRole} → {$newRole} (Total deposit: Rp " . number_format($totalDeposit) . ")");
        }
    }

    /**
     * Cek apakah role baru lebih tinggi dari role saat ini.
     */
    private function isHigherRole(string $newRole, string $currentRole): bool
    {
        $hierarchy = [
            'basic'    => 1,
            'gold'     => 2,
            'platinum' => 3,
            'seller'   => 4,
            'reseller' => 4,
            'admin'    => 5,
        ];

        $newLevel = $hierarchy[$newRole] ?? 0;
        $currentLevel = $hierarchy[$currentRole] ?? 0;

        return $newLevel > $currentLevel;
    }
}
