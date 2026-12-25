<?php

namespace App\Filament\Resources\TransactionDigiSellerResource\Pages;

use App\Filament\Resources\TransactionDigiSellerResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Table;
use App\Models\DigiflazzSellerOrder;

class ListTransactionDigiSeller extends ListRecords
{
    protected static string $resource = TransactionDigiSellerResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            TransactionDigiSellerResource\Widgets\TransactionStatsDigi::class,
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            // query kosong → table tidak punya data
            ->query(DigiflazzSellerOrder::query()->whereRaw('1 = 0'))

            // kosongkan semua kolom → Filament tidak render table sama sekali
            ->columns([])

            // kosongkan filter & action → memastikan tidak muncul apa-apa
            ->filters([])
            ->actions([])
            ->bulkActions([]);
    }
}
