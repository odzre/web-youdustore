<?php

namespace App\Filament\Resources;

use App\Models\UserLogin;
use Filament\Navigation\NavigationItem;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class ActiveUser
{
    public static function make(): NavigationItem
    {
        // hitung jumlah user aktif (last 5 menit)
        $activeUsers = UserLogin::with('user')
            ->where('last_active', '>=', Carbon::now()->subMinutes(5))
            ->get();

        $count = $activeUsers->count();

        $label = 'User Aktif (' . $count . ')';

        return NavigationItem::make($label)
            ->url('#') // biar bisa klik, nanti bisa diarahkan ke modal/page
            ->icon('heroicon-o-bell') // pakai ikon lonceng
            ->badge($count > 0 ? $count : null) // tampilkan badge
            ->group('Monitoring');
    }
}
