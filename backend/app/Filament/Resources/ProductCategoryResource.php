<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductCategoryResource\Pages;
use App\Filament\Resources\ProductCategoryResource\RelationManagers;
use App\Models\ProductCategory;
use App\Models\Game;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Forms\Components\Select;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ProductCategoryResource extends Resource
{
    protected static ?string $model = ProductCategory::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Manajemen Produk';

    protected static ?string $navigationLabel = 'Kategori Produk';
    protected static ?string $pluralModelLabel = 'Kategori Produk';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\FileUpload::make('logo')
                    ->image()
                    ->disk('public')
                    ->directory('product/category')
                    ->nullable(),

                Forms\Components\TextInput::make('title')
                    ->required()
                    ->maxLength(255),

                Forms\Components\Select::make('game')
                    ->label('Pilih Game')
                    ->options(fn() => Game::pluck('title', 'title')->toArray())
                    ->searchable()
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn(callable $set) => $set('product_ids', [])),

                // === Tambahan: Field Sort ===
                Forms\Components\TextInput::make('sort')
                    ->label('Urutan')
                    ->numeric()
                    ->default(0)
                    ->required(),

                // === Daftar Produk untuk dikategorikan ===
                Forms\Components\Section::make('Produk dalam Kategori ini')
                    ->description('Centang produk yang ingin dimasukkan ke kategori ini.')
                    ->schema([
                        Forms\Components\CheckboxList::make('product_ids')
                            ->label('')
                            ->options(function (callable $get) {
                                $gameName = $get('game');
                                if (empty($gameName)) {
                                    return [];
                                }

                                // Cari game dan ambil brands/brand
                                $game = Game::where('title', $gameName)->first();
                                if (!$game) {
                                    return [];
                                }

                                // Ambil brands dari mapping baru, fallback ke brand lama
                                $brands = $game->brands ?? [];
                                if (empty($brands)) {
                                    $brands = [$game->brand];
                                }

                                return \App\Models\Product::query()
                                    ->whereIn('brand', $brands)
                                    ->orderBy('title', 'asc')
                                    ->get()
                                    ->mapWithKeys(fn($p) => [
                                        $p->id => $p->title . ' — Rp ' . number_format($p->selling_price)
                                    ])
                                    ->toArray();
                            })
                            ->searchable()
                            ->bulkToggleable()
                            ->columns(1)
                            ->columnSpanFull(),
                    ])
                    ->collapsible()
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort', 'asc') // Urutkan otomatis
            ->columns([
                Tables\Columns\TextColumn::make('sort')
                    ->label('Urut')
                    ->sortable(),

                Tables\Columns\ImageColumn::make('logo'),

                Tables\Columns\TextColumn::make('title')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('game')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('products_count')
                    ->label('Jumlah Produk')
                    ->counts('products')
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->label('Created'),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProductCategories::route('/'),
            'create' => Pages\CreateProductCategory::route('/create'),
            'edit' => Pages\EditProductCategory::route('/{record}/edit'),
        ];
    }
}
