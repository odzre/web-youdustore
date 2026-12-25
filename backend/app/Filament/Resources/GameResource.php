<?php

namespace App\Filament\Resources;

use App\Filament\Resources\GameResource\Pages;
use App\Models\Game;
use App\Exports\GameExport;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Maatwebsite\Excel\Facades\Excel;

class GameResource extends Resource
{
    protected static ?string $model = Game::class;

    protected static ?string $navigationGroup = 'Manajemen Game';
    protected static ?string $navigationLabel = 'Game';
    protected static ?string $pluralModelLabel = 'Game';
    protected static ?string $navigationIcon = 'heroicon-o-cube';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\FileUpload::make('image')
                    ->label('Image Utama (500x500)')
                    ->image()
                    ->disk('public')
                    ->directory('game/image')
                    ->required(),

                Forms\Components\FileUpload::make('banner')
                    ->label('Banner (1920x458)')
                    ->image()
                    ->disk('public')
                    ->directory('game/banner'),
                Forms\Components\FileUpload::make('logo')
                    ->label('Logo (256x76)')
                    ->image()
                    ->disk('public')
                    ->directory('game/logo'),

                Forms\Components\FileUpload::make('character')
                    ->label('Character (450x637')
                    ->image()
                    ->disk('public')
                    ->directory('game/character'),

                Forms\Components\TextInput::make('title')
                    ->required()
                    ->maxLength(191)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn($state, callable $set) => $set('slug', \Illuminate\Support\Str::slug($state))),

                Forms\Components\TextInput::make('slug')
                    ->label('Slug')
                    ->maxLength(191)
                    ->unique(ignoreRecord: true)
                    ->helperText('Bisa diedit manual (disarankan tanpa spasi).')
                    ->required(),

                Forms\Components\TextInput::make('developers')
                    ->required()
                    ->maxLength(191),

                // ============================
                // VENDOR → BRAND → TYPE (Dynamic)
                // ============================
                Forms\Components\Section::make('Mapping Produk')
                    ->description('Pilih vendor, brand, dan type untuk mapping otomatis produk ke game ini.')
                    ->schema([

                        Forms\Components\Select::make('vendors')
                            ->label('Vendor (Provider)')
                            ->multiple()
                            ->searchable()
                            ->options(fn () => \App\Models\Product::query()
                                ->whereNotNull('provider')
                                ->where('provider', '!=', '')
                                ->pluck('provider', 'provider')
                                ->unique()
                                ->sort()
                                ->toArray()
                            )
                            ->live()
                            ->afterStateUpdated(function ($state, callable $set) {
                                // Reset brands & types saat vendor berubah
                                $set('brands', []);
                                $set('types', []);
                            })
                            ->helperText('Pilih satu atau lebih vendor/provider. Brand akan muncul sesuai vendor yang dipilih.')
                            ->columnSpanFull(),

                        Forms\Components\Select::make('brands')
                            ->label('Brand')
                            ->multiple()
                            ->searchable()
                            ->options(function (callable $get) {
                                $vendors = $get('vendors') ?? [];
                                if (empty($vendors)) {
                                    return [];
                                }

                                return \App\Models\Product::query()
                                    ->whereIn('provider', $vendors)
                                    ->whereNotNull('brand')
                                    ->where('brand', '!=', '')
                                    ->pluck('brand', 'brand')
                                    ->unique()
                                    ->sort()
                                    ->toArray();
                            })
                            ->live()
                            ->afterStateUpdated(function ($state, callable $set) {
                                // Auto-set brand utama dari brand pertama yang dipilih
                                if (!empty($state)) {
                                    $set('brand', $state[0]);
                                }
                                // Reset types saat brands berubah
                                $set('types', []);
                            })
                            ->helperText('Daftar brand/kategori yang tersedia dari vendor yang dipilih.')
                            ->columnSpanFull(),

                        Forms\Components\Select::make('types')
                            ->label('Type Produk (Digiflazz)')
                            ->multiple()
                            ->searchable()
                            ->options(function (callable $get) {
                                $vendors = $get('vendors') ?? [];
                                $brands  = $get('brands') ?? [];

                                // Hanya tampil jika digiflazz dipilih
                                if (!in_array('digiflazz', array_map('strtolower', $vendors))) {
                                    return [];
                                }

                                $query = \App\Models\Product::query()
                                    ->whereRaw('LOWER(provider) = ?', ['digiflazz'])
                                    ->whereNotNull('type')
                                    ->where('type', '!=', '');

                                // ✅ Filter berdasarkan brand yang dipilih
                                if (!empty($brands)) {
                                    $query->whereIn('brand', $brands);
                                }

                                return $query->pluck('type', 'type')
                                    ->unique()
                                    ->sort()
                                    ->toArray();
                            })
                            ->visible(function (callable $get) {
                                $vendors = $get('vendors') ?? [];
                                return in_array('digiflazz', array_map('strtolower', $vendors))
                                    || in_array('Digiflazz', $vendors);
                            })
                            ->helperText('Khusus Digiflazz: filter type sesuai brand yang dipilih.')
                            ->columnSpanFull(),
                    ])
                    ->collapsible()
                    ->columns(1),

                // Brand otomatis terisi dari brands pertama (hidden dari user)
                Forms\Components\Hidden::make('brand')
                    ->default('Null'),

                Forms\Components\Select::make('category_id')
                    ->label('Category')
                    ->relationship('category', 'title')
                    ->searchable()
                    ->preload()
                    ->required(),

                Forms\Components\RichEditor::make('description')
                    ->toolbarButtons([
                        'bold',
                        'italic',
                        'underline',
                        'strike',
                        'heading',
                        'bulletList',
                        'orderedList',
                        'blockquote',
                        'link',
                        'image',
                        'table',
                        'codeBlock',
                    ])
                    ->required()
                    ->columnSpanFull(),

                Forms\Components\Checkbox::make('populer')
                    ->label('Tandai sebagai game populer'),

                Forms\Components\Toggle::make('status')
                    ->required(),

                Forms\Components\Toggle::make('allow_multi_quantity')
                    ->label('Jumlah Pembelian')
                    ->helperText('Nonaktifkan jika Provider Vip Reseller Dan Optional Untuk Provider lain')
                    ->default(true)
                    ->columnSpanFull(),


                Forms\Components\TextInput::make('sort')
                    ->required()
                    ->numeric()
                    ->default(0),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')->label('Image'),
                Tables\Columns\ImageColumn::make('banner')->label('Banner'),
                Tables\Columns\ImageColumn::make('logo')->label('Logo'),
                Tables\Columns\ImageColumn::make('character')->label('Character'),
                Tables\Columns\TextColumn::make('title')->searchable(),
                Tables\Columns\TextColumn::make('developers')->searchable(),
                Tables\Columns\TextColumn::make('brand')->searchable(),
                Tables\Columns\TextColumn::make('vendors')
                    ->label('Vendors')
                    ->badge()
                    ->separator(',')
                    ->getStateUsing(fn ($record) => $record->vendors ?? [])
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('brands')
                    ->label('Brands')
                    ->badge()
                    ->separator(',')
                    ->getStateUsing(fn ($record) => $record->brands ?? [])
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('types')
                    ->label('Types')
                    ->badge()
                    ->separator(',')
                    ->getStateUsing(fn ($record) => $record->types ?? [])
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('category.title')->label('Category')->sortable()->searchable(),
                Tables\Columns\TextColumn::make('slug')->searchable(),
                Tables\Columns\IconColumn::make('status')->boolean(),
                Tables\Columns\IconColumn::make('allow_multi_quantity')
                    ->label('Multi Qty')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->sortable(),

                Tables\Columns\TextColumn::make('sort')->numeric()->sortable(),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),

                    Tables\Actions\BulkAction::make('export_excel')
                        ->label('Export Excel')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->action(function () {
                            return Excel::download(new GameExport, 'game_export_' . now()->format('Ymd_His') . '.xlsx');
                        }),

                    Tables\Actions\BulkAction::make('set_category')
                        ->label('Set Category')
                        ->icon('heroicon-o-tag')
                        ->form([
                            Forms\Components\Select::make('category_id')
                                ->label('Pilih Category Baru')
                                ->options(\App\Models\Category::pluck('title', 'id'))
                                ->searchable()
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data) {
                            $records->each->update(['category_id' => $data['category_id']]);
                        })
                        ->requiresConfirmation()
                        ->color('info'),

                    Tables\Actions\BulkAction::make('set_jumlah_pembelian')
                        ->label('Set Jumlah Pembelian')
                        ->icon('heroicon-o-adjustments-horizontal')
                        ->form([
                            Forms\Components\ToggleButtons::make('allow_multi_quantity')
                                ->label('Izinkan Multi Quantity')
                                ->options([
                                    true => 'Aktifkan',
                                    false => 'Nonaktifkan',
                                ])
                                ->colors([
                                    true => 'success',
                                    false => 'danger',
                                ])
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data) {
                            $records->each->update(['allow_multi_quantity' => $data['allow_multi_quantity']]);
                        })
                        ->requiresConfirmation()
                        ->color('warning'),

                    Tables\Actions\BulkAction::make('activate_status')
                        ->label('Aktifkan Status')
                        ->icon('heroicon-o-check-circle')
                        ->action(fn(Collection $records) => $records->each->update(['status' => true]))
                        ->requiresConfirmation()
                        ->color('success'),

                    Tables\Actions\BulkAction::make('deactivate_status')
                        ->label('Nonaktifkan Status')
                        ->icon('heroicon-o-x-circle')
                        ->action(fn(Collection $records) => $records->each->update(['status' => false]))
                        ->requiresConfirmation()
                        ->color('danger'),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) Game::count();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGames::route('/'),
            'create' => Pages\CreateGame::route('/create'),
            'edit' => Pages\EditGame::route('/{record}/edit'),
        ];
    }
}
