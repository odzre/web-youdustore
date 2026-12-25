<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VoucherLogResource\Pages;
use App\Models\VoucherLog;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;

class VoucherLogResource extends Resource
{
    protected static ?string $model = VoucherLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationGroup = 'Manajemen Voucher';
    protected static ?string $navigationLabel = 'Voucher Logs';
    protected static ?string $pluralModelLabel = 'Voucher Logs';
    protected static ?string $slug = 'voucher-logs';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('voucher.code')
                    ->label('Kode Voucher')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('user.name')
                    ->label('User')
                    ->sortable()
                    ->searchable()
                    ->placeholder('Guest'),

                TextColumn::make('order.order_id')
                    ->label('Order ID')
                    ->sortable()
                    ->copyable(),

                TextColumn::make('order.id_games')
                    ->label('ID Game')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('order.server_games')
                    ->label('Server')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('discount')
                    ->label('Diskon')
                    ->money('IDR', true)
                    ->badge()
                    ->color(fn($state) => $state > 0 ? 'success' : 'secondary'),

                TextColumn::make('ip')
                    ->label('IP')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('device')
                    ->label('Device')
                    ->limit(30),

                TextColumn::make('created_at')
                    ->label('Dipakai Pada')
                    ->dateTime('d M Y H:i'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('voucher_id')
                    ->label('Filter Voucher')
                    ->relationship('voucher', 'code'),

                Filter::make('created_at')
                    ->label('Tanggal')
                    ->form([
                        \Filament\Forms\Components\DatePicker::make('from')->label('Dari'),
                        \Filament\Forms\Components\DatePicker::make('until')->label('Sampai'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'], fn($q, $date) => $q->whereDate('created_at', '>=', $date))
                            ->when($data['until'], fn($q, $date) => $q->whereDate('created_at', '<=', $date));
                    }),
            ])
            ->actions([])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVoucherLogs::route('/'),
        ];
    }
}
