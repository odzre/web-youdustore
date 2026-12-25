<?php

namespace App\Filament\Reseller\Pages;

use App\Models\Order;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Carbon\Carbon;

class Transaksi extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationLabel = 'Transaksi';
    protected static ?string $title = 'Riwayat Transaksi';
    protected static string $view = 'filament.reseller.pages.transaksi';
    protected static ?int $navigationSort = 3;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Order::query()->where('user_id', auth()->id())->latest()
            )
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Tanggal')
                    ->dateTime('d M Y H:i:s')
                    ->sortable(),

                Tables\Columns\TextColumn::make('order_id')
                    ->label('Order ID')
                    ->searchable()
                    ->copyable()
                    ->size('sm'),

                Tables\Columns\TextColumn::make('games')
                    ->label('Game')
                    ->searchable()
                    ->limit(20)
                    ->tooltip(fn ($record) => $record->games),

                Tables\Columns\TextColumn::make('product')
                    ->label('Produk')
                    ->searchable()
                    ->limit(25)
                    ->tooltip(fn ($record) => $record->product),

                Tables\Columns\TextColumn::make('id_games')
                    ->label('ID Game')
                    ->size('sm')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('total_price')
                    ->label('Harga')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format($state, 0, ',', '.'))
                    ->sortable(),

                Tables\Columns\TextColumn::make('payment_method')
                    ->label('Pembayaran')
                    ->size('sm')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('payment_status')
                    ->label('Status Bayar')
                    ->badge()
                    ->color(fn (string $state): string => match (strtolower($state)) {
                        'paid', 'settlement' => 'success',
                        'unpaid', 'pending' => 'warning',
                        'expired', 'failed' => 'danger',
                        default => 'gray',
                    })
                    ->toggleable(),

                Tables\Columns\TextColumn::make('buy_status')
                    ->label('Status Transaksi')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Sukses' => 'success',
                        'Proses' => 'info',
                        'Pending' => 'warning',
                        'Gagal' => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('serial_number')
                    ->label('SN')
                    ->copyable()
                    ->copyMessage('SN berhasil disalin')
                    ->limit(20)
                    ->tooltip(fn ($record) => $record->serial_number)
                    ->toggleable()
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('provider')
                    ->label('Provider')
                    ->size('sm')
                    ->toggleable(isToggledHiddenByDefault: true),

                // Kecepatan transaksi
                Tables\Columns\TextColumn::make('speed')
                    ->label('Kecepatan')
                    ->getStateUsing(function ($record) {
                        if ($record->buy_status !== 'Sukses') {
                            return '-';
                        }

                        $created = Carbon::parse($record->created_at);
                        $updated = Carbon::parse($record->updated_at);
                        $diffSeconds = $created->diffInSeconds($updated);

                        if ($diffSeconds < 60) {
                            return $diffSeconds . ' detik';
                        } elseif ($diffSeconds < 3600) {
                            $minutes = floor($diffSeconds / 60);
                            $seconds = $diffSeconds % 60;
                            return $minutes . 'm ' . $seconds . 's';
                        } else {
                            $hours = floor($diffSeconds / 3600);
                            $minutes = floor(($diffSeconds % 3600) / 60);
                            return $hours . 'j ' . $minutes . 'm';
                        }
                    })
                    ->badge()
                    ->color(fn (string $state): string => match (true) {
                        $state === '-' => 'gray',
                        str_contains($state, 'detik') && (int) $state <= 30 => 'success',
                        str_contains($state, 'detik') => 'info',
                        str_contains($state, 'm') && !str_contains($state, 'j') => 'warning',
                        default => 'danger',
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('salin_sn')
                    ->label('Salin SN')
                    ->icon('heroicon-o-clipboard-document')
                    ->color('gray')
                    ->visible(fn (Order $record): bool => filled($record->serial_number))
                    ->alpineClickHandler(fn (Order $record): string => 'window.navigator.clipboard.writeText('
                        . \Illuminate\Support\Js::from($record->serial_number)
                        . '); new FilamentNotification().title(\'SN berhasil disalin\').success().send()'
                    ),
            ])
            ->filters([
                SelectFilter::make('buy_status')
                    ->label('Status Transaksi')
                    ->options([
                        'Pending' => 'Pending',
                        'Proses'  => 'Proses',
                        'Sukses'  => 'Sukses',
                        'Gagal'   => 'Gagal',
                    ]),
                SelectFilter::make('payment_method')
                    ->label('Metode Bayar')
                    ->options(fn () => Order::where('user_id', auth()->id())
                        ->whereNotNull('payment_method')
                        ->distinct()
                        ->pluck('payment_method', 'payment_method')
                        ->toArray()
                    ),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50, 100])
            ->striped();
    }
}
