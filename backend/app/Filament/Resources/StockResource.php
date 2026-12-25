<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StockResource\Pages;
use App\Models\Stock;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Filters\SelectFilter;
use Filament\Notifications\Notification;

class StockResource extends Resource
{
    protected static ?string $model = Stock::class;

    protected static ?string $navigationIcon = 'heroicon-o-archive-box';
    protected static ?string $navigationLabel = 'Stok';
    protected static ?string $pluralLabel = 'Stok';
    protected static ?string $navigationGroup = 'Manajemen Stok';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('type')
                    ->label('Tipe Stok')
                    ->options([
                        'apps_premium' => 'Apps Premium',
                        'voucher'      => 'Voucher',
                    ])
                    ->required()
                    ->reactive()
                    ->afterStateUpdated(fn (Forms\Set $set) => $set('product_id', null)),

                Forms\Components\Select::make('product_id')
                    ->label('Produk')
                    ->searchable()
                    ->required()
                    ->options(function (Forms\Get $get) {
                        $type = $get('type');
                        if (!$type) return [];

                        return Product::where('provider', 'stock')
                            ->where('type_transaction', $type)
                            ->where('status', 1)
                            ->pluck('title', 'id')
                            ->toArray();
                    })
                    ->helperText('Hanya produk dengan provider "Stock" yang muncul di sini.'),

                // === Fields untuk Apps Premium ===
                Forms\Components\TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->required()
                    ->visible(fn (Forms\Get $get) => $get('type') === 'apps_premium'),

                Forms\Components\TextInput::make('password')
                    ->label('Password')
                    ->required()
                    ->visible(fn (Forms\Get $get) => $get('type') === 'apps_premium'),

                Forms\Components\TextInput::make('pin')
                    ->label('PIN / Kode (Opsional)')
                    ->nullable()
                    ->visible(fn (Forms\Get $get) => $get('type') === 'apps_premium'),

                // === Fields untuk Voucher ===
                Forms\Components\Textarea::make('voucher_codes')
                    ->label('Kode Voucher')
                    ->required()
                    ->rows(5)
                    ->helperText('Pisahkan kode voucher dengan tanda koma (,) untuk input massal. Contoh: CODE1,CODE2,CODE3')
                    ->visible(fn (Forms\Get $get) => $get('type') === 'voucher'),

                // === Status (hanya untuk edit) ===
                Forms\Components\Select::make('status')
                    ->label('Status')
                    ->options([
                        'available' => 'Tersedia',
                        'sold'      => 'Terjual',
                    ])
                    ->default('available')
                    ->required()
                    ->visibleOn('edit'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('product.title')
                    ->label('Produk')
                    ->searchable()
                    ->sortable()
                    ->limit(30),

                Tables\Columns\TextColumn::make('type')
                    ->label('Tipe')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'apps_premium' => 'info',
                        'voucher'      => 'warning',
                        default        => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'apps_premium' => 'Apps Premium',
                        'voucher'      => 'Voucher',
                        default        => $state,
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->toggleable()
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('voucher_code')
                    ->label('Kode Voucher')
                    ->searchable()
                    ->toggleable()
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'available' => 'success',
                        'sold'      => 'danger',
                        default     => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'available' => 'Tersedia',
                        'sold'      => 'Terjual',
                        default     => $state,
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('order_id')
                    ->label('Order ID')
                    ->searchable()
                    ->toggleable()
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('sold_at')
                    ->label('Terjual Pada')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('type')
                    ->label('Tipe')
                    ->options([
                        'apps_premium' => 'Apps Premium',
                        'voucher'      => 'Voucher',
                    ]),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'available' => 'Tersedia',
                        'sold'      => 'Terjual',
                    ]),
                SelectFilter::make('product_id')
                    ->label('Produk')
                    ->searchable()
                    ->options(fn () => Product::where('provider', 'stock')->pluck('title', 'id')->toArray()),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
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

    public static function getNavigationBadge(): ?string
    {
        return (string) Stock::where('status', 'available')->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return Stock::where('status', 'available')->count() > 0 ? 'success' : 'danger';
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListStocks::route('/'),
            'create' => Pages\CreateStock::route('/create'),
            'edit'   => Pages\EditStock::route('/{record}/edit'),
        ];
    }
}
