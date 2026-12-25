<?php

namespace App\Filament\Resources;

use App\Models\SaldoLog;
use Filament\Forms;
use Filament\Tables;
use Filament\Forms\Form;
use Filament\Tables\Table;
use Filament\Resources\Resource;
use App\Filament\Resources\SaldoLogResource\Pages;

class SaldoLogResource extends Resource
{
    protected static ?string $model = SaldoLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';

    protected static ?string $navigationGroup = 'User Management';
    protected static ?string $label = 'Balance Log';
    protected static ?string $pluralLabel = 'Balance Logs';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.email')->label('User Email'),

                Tables\Columns\BadgeColumn::make('type')
                    ->label('Type')
                    ->colors([
                        'danger' => 'debit',
                        'success' => 'credit',
                    ]),

                Tables\Columns\TextColumn::make('amount')
                    ->label('Amount (IDR)')
                    ->formatStateUsing(fn($state) => 'IDR ' . number_format($state, 0, '.', ',')),

                Tables\Columns\TextColumn::make('description')
                    ->label('Description')
                    ->wrap(),

                Tables\Columns\TextColumn::make('order_id')->label('Order ID'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created At')
                    ->dateTime('d M Y, H:i'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label('Type')
                    ->options([
                        'debit' => 'Debit',
                        'credit' => 'Credit',
                    ]),
                Tables\Filters\SelectFilter::make('user_id')
                    ->relationship('user', 'email')
                    ->label('User'),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSaldoLogs::route('/'),
        ];
    }
}
