<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DigisellerProductResource\Pages;
use App\Models\Product;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\BulkAction;

class DigisellerProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $navigationGroup = 'Manajemen Seller Digiflazz';
    protected static ?string $navigationLabel = 'Produk Digiseller';
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';

    public static function shouldRegisterNavigation(): bool
    {
        return filter_var(config('services.providers.digiflazzSeller'), FILTER_VALIDATE_BOOLEAN);
    }


    public static function table(Table $table): Table
    {
        return $table
            ->query(
                Product::query()->where('is_seller_product', true)
            )

            ->searchable()

            ->filters([
                Tables\Filters\SelectFilter::make('brand')
                    ->label('Filter Brand')
                    ->options(
                        Product::where('is_seller_product', true)
                            ->select('brand')
                            ->distinct()
                            ->pluck('brand', 'brand')
                    ),

                Tables\Filters\SelectFilter::make('provider')
                    ->label('Filter Provider')
                    ->options(
                        Product::where('is_seller_product', true)
                            ->select('provider')
                            ->distinct()
                            ->pluck('provider', 'provider')
                    ),

                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        1 => 'Active',
                        0 => 'Inactive',
                    ]),
            ])

            ->columns([
                Tables\Columns\TextColumn::make('brand')
                    ->label('Brand')
                    ->searchable(),

                Tables\Columns\TextColumn::make('code')
                    ->label('Code')
                    ->searchable(),

                Tables\Columns\TextColumn::make('title')
                    ->label('Title')
                    ->wrap()
                    ->searchable(),

                Tables\Columns\TextColumn::make('seller_price')
                    ->label('Seller Price')
                    ->numeric(),

                Tables\Columns\TextColumn::make('selling_price_gold')
                    ->label('Price Gold')
                    ->numeric(),

                Tables\Columns\TextColumn::make('provider')
                    ->label('Provider'),

                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->formatStateUsing(fn($state) => $state == 1 ? 'Active' : 'Inactive')
                    ->color(fn($state) => $state == 1 ? 'success' : 'danger'),
            ])

            // Tidak ada action per row
            ->actions([])

            // ============================
            // 🔴 BULK ACTION REMOVE
            // ============================
            ->bulkActions([
                BulkAction::make('remove_bulk')
                    ->label('Remove dari Digiseller')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function ($records) {
                        foreach ($records as $record) {
                            $record->update(['is_seller_product' => false]);
                        }
                    })
                    ->deselectRecordsAfterCompletion(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageDigisellerProducts::route('/'),
        ];
    }
}
