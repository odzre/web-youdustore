<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Widgets\PieChartWidget;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;

class OrderStatusChart extends PieChartWidget
{

    public static ?int $sort = 2;
    public function getColumnSpan(): int|string|array
    {
        return 1;
    }
    protected static ?string $heading = 'Grafik Transaksi';

    #[Url]
    public ?string $filter = 'today'; // Default: Hari Ini

    protected function getData(): array
    {
        $dateRange = $this->getDateRange();

        $pending = Order::where('buy_status', 'Pending')->whereBetween('created_at', $dateRange)->count();
        $sukses  = Order::where('buy_status', 'Sukses')->whereBetween('created_at', $dateRange)->count();
        $batal   = Order::where('buy_status', 'Batal')->whereBetween('created_at', $dateRange)->count();

        return [
            'labels' => ['Pending', 'Sukses', 'Batal'],
            'datasets' => [
                [
                    'data' => [$pending, $sukses, $batal],
                    'backgroundColor' => [
                        'rgba(255, 193, 7, 0.8)',   // kuning (Pending)
                        'rgba(40, 167, 69, 0.8)',   // hijau (Sukses)
                        'rgba(220, 53, 69, 0.8)',   // merah (Batal)
                    ],
                    'borderColor' => '#ffffff',
                    'borderWidth' => 2,
                ],
            ],
        ];
    }

    private function getDateRange(): array
    {
        $now = Carbon::now();

        return match ($this->filter) {
            'today' => [Carbon::today(), $now],
            'this_week' => [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()],
            'this_month' => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
            'this_year' => [$now->copy()->startOfYear(), $now->copy()->endOfYear()],
            default => [Carbon::minValue(), $now],
        };
    }

    protected function getFilters(): ?array
    {
        return [
            'today' => 'Hari Ini',
            'this_week' => 'Minggu Ini',
            'this_month' => 'Bulan Ini',
            'this_year' => 'Tahun Ini',
        ];
    }

    // Opsional: bikin lubang tengah biar seperti donat, bukan pie penuh
    protected static ?array $options = [
        'cutout' => '60%',
        'plugins' => [
            'legend' => [
                'position' => 'bottom',
            ],
        ],
    ];
}
