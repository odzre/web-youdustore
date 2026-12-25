<?php

namespace App\Filament\Resources;

use App\Models\Product;
use App\Models\ProductPromotion;
use App\Filament\Resources\ProductPromotionResource\Pages;
use App\Filament\Resources\ProductPromotionResource\RelationManagers;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ProductPromotionResource extends Resource
{
    protected static ?string $model = ProductPromotion::class;

    protected static ?string $navigationIcon = 'heroicon-o-fire';

    protected static ?string $navigationGroup = 'Manajemen Produk';
    protected static ?string $navigationLabel = 'Produk Promo';
    protected static ?string $pluralModelLabel = 'Produk Promo';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('product_id')
                    ->label('Produk')
                    ->searchable()
                    ->options(
                        Product::with('gameByBrand')->get()->mapWithKeys(function ($product) {
                            $label = $product->title;

                            if ($product->brand) {
                                $label .= ' - ' . $product->brand;
                            }

                            return [$product->id => $label];
                        })
                    )
                    ->required()
                    ->reactive()
                    ->afterStateUpdated(function ($state, callable $set, callable $get) {
                        $product = Product::find($state);

                        if ($product) {
                            $set('selling_price', $product->selling_price);
                            $set('seller_price', $product->seller_price);


                            if (empty($get('title'))) {
                                $set('title', 'Promo ' . $product->brand);
                            }
                        } else {
                            $set('selling_price', null);
                            $set('seller_price', null);
                        }
                    }),

                Forms\Components\TextInput::make('title')
                    ->label('Judul Promo')
                    ->required()
                    ->maxLength(100),
                Forms\Components\TextInput::make('seller_price')
                    ->label('Harga Modal')
                    ->disabled()
                    ->numeric()
                    ->dehydrated(false),

                Forms\Components\TextInput::make('selling_price')
                    ->label('Harga Normal')
                    ->disabled()
                    ->numeric()
                    ->dehydrated(false),

                Forms\Components\TextInput::make('promo_price')
                    ->label('Harga Promo')
                    ->numeric()
                    ->required(),

                Forms\Components\TextInput::make('stock')
                    ->label('Stok Promo')
                    ->numeric()
                    ->minValue(0)
                    ->placeholder('Masukkan jumlah stok promo')
                    ->required(),

                Forms\Components\TextInput::make('stock_usage')
                    ->label('Stok Terpakai')
                    ->numeric()
                    ->disabled()
                    ->dehydrated(false)
                    ->helperText('Jumlah stok yang sudah digunakan'),

                Forms\Components\DateTimePicker::make('start_at')
                    ->label('Mulai Promo')
                    ->required(),

                Forms\Components\DateTimePicker::make('end_at')
                    ->label('Selesai Promo')
                    ->required(),

                Forms\Components\Toggle::make('is_active')
                    ->label('Aktifkan Promo')
                    ->default(true),

                Forms\Components\Toggle::make('show_in_home')
                    ->label('Tampilkan di Home')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')->label('Judul Promo')->searchable(),
                Tables\Columns\TextColumn::make('product.title')->label('Produk')->searchable(),
                Tables\Columns\TextColumn::make('promo_price')->money('IDR')->label('Harga Promo'),
                Tables\Columns\TextColumn::make('stock')
                    ->label('Stok')
                    ->sortable(),

                Tables\Columns\TextColumn::make('stock_usage')
                    ->label('Terpakai')
                    ->sortable(),

                Tables\Columns\TextColumn::make('start_at')->label('Mulai')->dateTime(),
                Tables\Columns\TextColumn::make('end_at')->label('Selesai')->dateTime(),
                Tables\Columns\ToggleColumn::make('is_active')->label('Aktif'),
            ])
            ->defaultSort('start_at', 'desc')
            ->filters([])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) \App\Models\ProductPromotion::count();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProductPromotions::route('/'),
            'create' => Pages\CreateProductPromotion::route('/create'),
            'edit' => Pages\EditProductPromotion::route('/{record}/edit'),
        ];
    }
}
