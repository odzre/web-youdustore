<?php

namespace App\Filament\Resources\TransactionDigiSellerResource\Widgets;

use App\Models\DigiflazzSellerOrder;
use Carbon\Carbon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Card;
use Illuminate\Database\Eloquent\Builder;

class TransactionStatsDigi extends BaseWidget
{
    protected function getCards(): array
    {
        $todayQuery = $this->getScopedQuery('today');
        $weekQuery = $this->getScopedQuery('week');
        $monthQuery = $this->getScopedQuery('month');
        $yearQuery = $this->getScopedQuery('year');
        $allQuery = DigiflazzSellerOrder::query();

        return [
            // PROFIT CARDS
            $this->profitCard('Profit Hari Ini', $todayQuery),
            $this->profitCard('Profit Minggu Ini', $weekQuery),
            $this->profitCard('Profit Bulan Ini', $monthQuery),
            $this->profitCard('Profit Tahun Ini', $yearQuery),
            $this->profitCard('Profit Keseluruhan', $allQuery),

            // TRANSAKSI CARDS
            $this->transactionCountCard('Transaksi Hari Ini', $todayQuery, 'info', 'heroicon-o-calendar'),
            $this->transactionCountCard('Transaksi Minggu Ini', $weekQuery, 'success', 'heroicon-o-clock'),
            $this->transactionCountCard('Transaksi Bulan Ini', $monthQuery, 'warning', 'heroicon-o-chart-bar'),
            $this->transactionCountCard('Transaksi Tahun Ini', $yearQuery, 'secondary', 'heroicon-o-calendar-days'),


            // TOTAL TRANSAKSI
            Card::make('Total Transaksi Digiflazz', (clone $allQuery)->count())
                ->description('Semua transaksi terdata')
                ->color('primary')
                ->icon('heroicon-o-chart-pie'),

        ];
    }

    /**
     * Helper to get scoped transaction query.
     *
     * @param string $scope
     * @return Builder
     */
    private function getScopedQuery(string $scope): Builder
    {
        return match ($scope) {
            'today' => DigiflazzSellerOrder::whereDate('created_at', today()),


            'week' => DigiflazzSellerOrder::whereBetween('created_at', [
                now()->startOfWeek(Carbon::SUNDAY),
                now()->endOfWeek(Carbon::SUNDAY)
            ]),

            'month' => DigiflazzSellerOrder::whereBetween('created_at', [
                now()->startOfMonth(),
                now()->endOfMonth()
            ]),

            'year' => DigiflazzSellerOrder::whereYear('created_at', now()->year),

            default => DigiflazzSellerOrder::query(),
        };
    }

    /**
     * Generate a profit card.
     *
     * @param string $title
     * @param Builder $query
     * @return Card
     */
    private function profitCard(string $title, Builder $query): Card
    {
        $profit = (clone $query)->where('buy_status', 'Sukses')->sum('profit');

        return Card::make($title, 'IDR ' . number_format($profit, 0, ',', '.'))
            ->icon('heroicon-o-banknotes')
            ->description($title)
            ->color('dark');
    }

    /**
     * Generate a transaction count card with status breakdown.
     *
     * @param string $title
     * @param Builder $query
     * @param string $color
     * @param string $icon
     * @return Card
     */
    private function transactionCountCard(string $title, Builder $query, string $color, string $icon): Card
    {
        $count = (clone $query)->count();

        return Card::make($title, $count)
            ->description($this->formatTransactions($query))
            ->color($color)
            ->icon($icon);
    }



    /**
     * Format transaction status breakdown for description.
     *
     * @param Builder|null $query
     * @return string
     */
    private function formatTransactions(?Builder $query = null): string
    {
        $query = $query ?? DigiflazzSellerOrder::query();

        $sukses = (clone $query)->where('buy_status', 'Sukses')->count();
        $pending = (clone $query)->where('buy_status', 'Pending')->count();
        $gagal = (clone $query)->where('buy_status', 'Gagal')->count();

        return "Sukses: {$sukses} | Pending: {$pending} | Gagal: {$gagal}";
    }
}
