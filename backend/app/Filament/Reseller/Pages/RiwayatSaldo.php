<?php

namespace App\Filament\Reseller\Pages;

use App\Models\SaldoLog;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;

class RiwayatSaldo extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-arrows-right-left';
    protected static ?string $navigationLabel = 'Mutasi';
    protected static ?string $title = 'Mutasi Saldo';
    protected static string $view = 'filament.reseller.pages.riwayat-saldo';
    protected static ?int $navigationSort = 4;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                SaldoLog::query()->where('user_id', auth()->id())->latest()
            )
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Tanggal')
                    ->dateTime('d M Y H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'credit' => 'Masuk',
                        'debit'  => 'Keluar',
                        'info'   => 'Info',
                        default  => ucfirst($state),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'credit'  => 'success',
                        'debit'   => 'danger',
                        'info'    => 'info',
                        default   => 'gray',
                    }),

                Tables\Columns\TextColumn::make('amount')
                    ->label('Jumlah')
                    ->formatStateUsing(function ($state, $record) {
                        $isCredit = in_array($record->type, ['credit', 'deposit', 'refund']);
                        $prefix = $isCredit ? '+ ' : '- ';
                        return $prefix . 'Rp ' . number_format(abs($state), 0, ',', '.');
                    })
                    ->color(function ($record) {
                        return in_array($record->type, ['credit', 'deposit', 'refund']) ? 'success' : 'danger';
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('amount_before')
                    ->label('Saldo Sebelum')
                    ->formatStateUsing(fn($state) => 'Rp ' . number_format($state, 0, ',', '.'))
                    ->toggleable(),

                Tables\Columns\TextColumn::make('amount_after')
                    ->label('Saldo Sesudah')
                    ->formatStateUsing(fn($state) => 'Rp ' . number_format($state, 0, ',', '.'))
                    ->toggleable(),

                Tables\Columns\TextColumn::make('description')
                    ->label('Keterangan')
                    ->limit(50)
                    ->tooltip(fn($record) => $record->description)
                    ->searchable(),

                Tables\Columns\TextColumn::make('order_id')
                    ->label('Order ID')
                    ->searchable()
                    ->copyable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Tipe Mutasi')
                    ->options([
                        'credit'     => 'Masuk (Credit)',
                        'debit'      => 'Keluar (Debit)',
                        'info'       => 'Info',
                    ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50, 100])
            ->striped();
    }
}
