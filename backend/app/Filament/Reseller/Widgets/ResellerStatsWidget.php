<?php

namespace App\Filament\Reseller\Widgets;

use App\Models\Order;
use App\Models\SaldoLog;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Card;

class ResellerStatsWidget extends BaseWidget
{
    protected function getCards(): array
    {
        $userId = auth()->id();
        $today = now()->toDateString();

        // Statistik utama
        $transaksiHariIni = Order::where('user_id', $userId)
            ->whereDate('created_at', $today)
            ->count();

        $totalPenjualan = Order::where('user_id', $userId)
            ->where('buy_status', 'Sukses')
            ->sum('total_price');

        $totalDeposit = SaldoLog::where('user_id', $userId)
            ->where('type', 'deposit')
            ->sum('amount');

        $saldoUser = auth()->user()->saldo ?? 0;

        // Status cards
        $menunggu = Order::where('user_id', $userId)
            ->whereDate('created_at', $today)
            ->where('buy_status', 'Pending')
            ->count();

        $dalamProses = Order::where('user_id', $userId)
            ->whereDate('created_at', $today)
            ->where('buy_status', 'Proses')
            ->count();

        $sukses = Order::where('user_id', $userId)
            ->whereDate('created_at', $today)
            ->where('buy_status', 'Sukses')
            ->count();

        $gagal = Order::where('user_id', $userId)
            ->whereDate('created_at', $today)
            ->where('buy_status', 'Gagal')
            ->count();

        return [
            Card::make('Transaksi Hari Ini', $transaksiHariIni)
                ->icon('heroicon-o-shopping-cart')
                ->description('Total transaksi hari ini')
                ->color('primary'),

            Card::make('Total Penjualan', 'Rp ' . number_format($totalPenjualan, 0, ',', '.'))
                ->icon('heroicon-o-currency-dollar')
                ->description('Penjualan sukses (semua waktu)')
                ->color('success'),

            Card::make('Total Deposit', 'Rp ' . number_format($totalDeposit, 0, ',', '.'))
                ->icon('heroicon-o-arrow-down-tray')
                ->description('Total deposit saldo')
                ->color('warning'),

            Card::make('Saldo Saat Ini', 'Rp ' . number_format($saldoUser, 0, ',', '.'))
                ->icon('heroicon-o-wallet')
                ->description('Sisa saldo Anda')
                ->color('info'),

            Card::make('Menunggu', $menunggu)
                ->icon('heroicon-o-clock')
                ->description('Pending hari ini')
                ->color('warning'),

            Card::make('Dalam Proses', $dalamProses)
                ->icon('heroicon-o-arrow-path')
                ->description('Proses hari ini')
                ->color('primary'),

            Card::make('Sukses', $sukses)
                ->icon('heroicon-o-check-circle')
                ->description('Sukses hari ini')
                ->color('success'),

            Card::make('Gagal', $gagal)
                ->icon('heroicon-o-x-circle')
                ->description('Gagal hari ini')
                ->color('danger'),
        ];
    }

    protected function getColumns(): int
    {
        return 4;
    }
}
