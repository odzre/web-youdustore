<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductTitleResource\Pages;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Filters\SelectFilter;

class ProductTitleResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $navigationGroup = 'Manajemen Produk';
    protected static ?string $navigationLabel = 'Edit Nama Produk';
    protected static ?string $pluralModelLabel = 'Nama Produk';
    protected static ?string $navigationIcon = 'heroicon-o-pencil-square';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('title')
                ->label('Nama Produk')
                ->required()
                ->maxLength(191),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->query(
                Product::query()
                    ->select(['id', 'brand', 'title'])
                    ->orderBy('brand')
            )
            ->columns([
                Tables\Columns\TextColumn::make('brand')
                    ->label('Brand')
                    ->sortable()
                    ->searchable(),

                TextInputColumn::make('title')
                    ->label('Nama Produk')
                    ->rules(['required', 'max:191'])
                    ->sortable()
                    ->searchable()
                    ->afterStateUpdated(fn(Product $record, $state) => $record->update(['title' => $state])),
            ])
            ->filters([
                SelectFilter::make('brand')
                    ->label('Pilih Brand')
                    ->options(fn() => Product::query()
                        ->distinct()
                        ->orderBy('brand')
                        ->pluck('brand', 'brand')
                        ->toArray())
                    ->searchable(),
            ])
            ->actions([]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListProductTitles::route('/'),
            'create' => Pages\CreateProductTitle::route('/create'),
            'edit'   => Pages\EditProductTitle::route('/{record}/edit'),
        ];
    }
}
