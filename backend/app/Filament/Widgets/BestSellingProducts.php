<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Tables;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class BestSellingProducts extends TableWidget
{
    public static ?int $sort = 3;
    protected int|string|array $columnSpan = 1;

    protected static ?string $heading = 'Produk Terlaris';

    public function getTableQuery(): Builder
    {
        return Order::query()
            ->selectRaw('
                MIN(id) as id,
                product,
                COUNT(*) as total_sold,
                SUM(total_price) as total
            ')
            ->where('buy_status', 'Sukses')
            ->groupBy('product')
            ->orderByDesc('total_sold')
            ->limit(5); // hanya 5 produk
    }

    protected function getTableColumns(): array
    {
        return [
            Tables\Columns\TextColumn::make('product')
                ->label('Produk')
                ->limit(100), // search dihapus

            Tables\Columns\TextColumn::make('total_sold')
                ->label('Terjual')
                ->alignCenter(),

            Tables\Columns\TextColumn::make('total')
                ->label('Total')
                ->formatStateUsing(function ($state) {
                    $currency = appCurrency();
                    $symbol = $currency === 'MYR' ? 'RM' : 'Rp';
                    return $symbol . ' ' . number_format($state, 0, ',', '.');
                }),
        ];
    }

    public function getTableRecordKey($record): string
    {
        return (string) $record->id;
    }
}
