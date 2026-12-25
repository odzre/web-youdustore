<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Models\Product;
use App\Models\ProductCategory;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Tables\Actions\BulkAction;
use Illuminate\Support\Collection;
use Filament\Forms\Components\RichEditor;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use App\Services\UniPlayService;
use App\Jobs\SyncProductJob;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;
    protected static ?string $navigationGroup = 'Manajemen Produk';
    protected static ?string $navigationLabel = 'Produk';
    protected static ?string $pluralModelLabel = 'Produk';
    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\FileUpload::make('images')->image()->disk('public')->directory('product'),
            Forms\Components\TextInput::make('code')->label('Product Code')->unique(ignoreRecord: true)->required()->maxLength(191),
            Forms\Components\TextInput::make('title')->required()->maxLength(191),
            Forms\Components\TextInput::make('brand')->required()->maxLength(191)->helperText('Sesuaikan brand produk dengan brand pada game agar produk ini tampil sesuai dengan gamenya'),
            Forms\Components\Select::make('type')
                ->options(function () {
                    $defaults = [
                        'Umum'    => 'Umum',
                        'Prepaid' => 'Prepaid',
                        'Akun'    => 'Akun',
                    ];
                    $fromDb = \App\Models\Product::query()
                        ->whereNotNull('type')
                        ->where('type', '!=', '')
                        ->pluck('type', 'type')
                        ->unique()
                        ->toArray();

                    return array_merge($defaults, $fromDb);
                })
                ->searchable()
                ->required(),
            Forms\Components\Select::make('category')->label('Pilih Kategori')->options(fn() => ProductCategory::pluck('title', 'id')->toArray())->searchable(),
            Forms\Components\Select::make('type_transaction')->options(['otomatis' => 'Otomatis', 'manual' => 'Manual', 'apps_premium' => 'Apps Premium (Stok)', 'voucher' => 'Voucher (Stok)'])->required()->helperText('Otomatis/Manual = provider luar. Apps Premium/Voucher = pakai stok internal.'),
            Forms\Components\TextInput::make('seller_price')
                ->required()
                ->numeric()
                ->prefix(appCurrency()),

            Forms\Components\TextInput::make('selling_price_guest')
                ->label('Selling Price Guest')
                ->required()
                ->numeric()
                ->prefix(appCurrency())
                ->helperText('Harga untuk user yang belum login'),

            Forms\Components\TextInput::make('selling_price')
                ->label('Selling Price Basic')
                ->required()
                ->numeric()
                ->prefix(appCurrency()),

            Forms\Components\TextInput::make('selling_price_gold')
                ->label('Selling Price Gold')
                ->required()
                ->numeric()
                ->prefix(appCurrency()),

            Forms\Components\TextInput::make('selling_price_platinum')
                ->label('Selling Price Platinum')
                ->required()
                ->numeric()
                ->prefix(appCurrency()),

            Forms\Components\TextInput::make('selling_price_reseller')
                ->label('Selling Price Reseller')
                ->required()
                ->numeric()
                ->prefix(appCurrency()),

            Forms\Components\TextInput::make('selling_price_seller')
                ->label('Selling Price Seller')
                ->numeric()
                ->prefix(appCurrency())
                ->helperText('Opsional. Kosongkan agar otomatis mengikuti harga Reseller.'),

            Forms\Components\TextInput::make('profit_guest')
                ->label('Profit Guest')
                ->required()
                ->numeric()
                ->prefix(appCurrency()),

            Forms\Components\TextInput::make('profit')
                ->label('Profit Basic')
                ->required()
                ->numeric()
                ->prefix(appCurrency()),

            Forms\Components\TextInput::make('profit_gold')
                ->label('Profit Gold')
                ->required()
                ->numeric()
                ->prefix(appCurrency()),

            Forms\Components\TextInput::make('profit_platinum')
                ->label('Profit Platinum')
                ->required()
                ->numeric()
                ->prefix(appCurrency()),

            Forms\Components\TextInput::make('profit_reseller')
                ->label('Profit Reseller')
                ->required()
                ->numeric()
                ->prefix(appCurrency()),

            Forms\Components\TextInput::make('profit_seller')
                ->label('Profit Seller')
                ->numeric()
                ->prefix(appCurrency())
                ->helperText('Opsional. Kosongkan agar otomatis mengikuti profit Reseller.'),

            RichEditor::make('description')->label('Deskripsi')->columnSpanFull(),
            Forms\Components\Select::make('provider')->options([
                'Digiflazz' => 'Digiflazz',
                'vipreseller' => 'VipReseller',
                'Moogold'     => 'Moogold',
                'yigames'     => 'YIGames',
                'excellstore' => 'ExcellStore',
                'tokovoucher' => 'TokoVoucher',
                'tokofrans'   => 'Tokofrans',
                'uniplay'     => 'UniPlay',
                'nvdstore'    => 'NVDSTORE',
                'gamezone'    => 'GamezoneShop',
                'butterflyshop' => 'Butterflyshop',
                'mytopupku'   => 'MYTOPUPKU',
                'rezzxtools'  => 'RezzxTools',
                'vipbestmods' => 'VipBestMods',
                'fluorite'    => 'Fluorite',
                'manual' => 'Manual',
                'stock'  => 'Stock',
            ])->required(),
            Forms\Components\TextInput::make('entitas_id')
                ->label('Entitas ID / SKU Provider')
                ->maxLength(191)
                ->helperText('Boleh diisi manual atau otomatis dari provider (optional)'),
            Forms\Components\Toggle::make('status')->required(),
            Forms\Components\Toggle::make('locked_status')
                ->label('Kunci Status')
                ->helperText('Jika diaktifkan, produk tidak akan diubah otomatis saat sync.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('images'),
                Tables\Columns\TextColumn::make('brand')->searchable(),
                Tables\Columns\TextColumn::make('code')->sortable()->searchable(),
                Tables\Columns\TextColumn::make('title')->searchable(),
                Tables\Columns\TextColumn::make('category')->searchable(),
                Tables\Columns\TextColumn::make('seller_price')
                    ->label('Seller Price')
                    ->formatStateUsing(fn($state) => appCurrency() . ' ' . number_format($state))
                    ->sortable(),

                Tables\Columns\TextColumn::make('selling_price_guest')
                    ->label('Price Guest')
                    ->formatStateUsing(fn($state) => appCurrency() . ' ' . number_format($state))
                    ->sortable(),

                Tables\Columns\TextColumn::make('selling_price')
                    ->label('Price Basic')
                    ->formatStateUsing(fn($state) => appCurrency() . ' ' . number_format($state))
                    ->sortable(),

                Tables\Columns\TextColumn::make('selling_price_gold')
                    ->label('Price Gold')
                    ->formatStateUsing(fn($state) => appCurrency() . ' ' . number_format($state))
                    ->sortable(),

                Tables\Columns\TextColumn::make('selling_price_platinum')
                    ->label('Price Platinum')
                    ->formatStateUsing(fn($state) => appCurrency() . ' ' . number_format($state))
                    ->sortable(),

                Tables\Columns\TextColumn::make('selling_price_reseller')
                    ->label('Price Reseller')
                    ->formatStateUsing(fn($state) => appCurrency() . ' ' . number_format($state))
                    ->sortable(),

                Tables\Columns\TextColumn::make('selling_price_seller')
                    ->label('Price Seller')
                    ->getStateUsing(fn($record) => $record->selling_price_seller ?? $record->selling_price_reseller)
                    ->formatStateUsing(fn($state) => appCurrency() . ' ' . number_format($state))
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('profit_guest')
                    ->label('Profit Guest')
                    ->formatStateUsing(fn($state) => appCurrency() . ' ' . number_format($state))
                    ->sortable(),

                Tables\Columns\TextColumn::make('profit')
                    ->label('Profit Basic')
                    ->formatStateUsing(fn($state) => appCurrency() . ' ' . number_format($state))
                    ->sortable(),

                Tables\Columns\TextColumn::make('profit_gold')
                    ->label('Profit Gold')
                    ->formatStateUsing(fn($state) => appCurrency() . ' ' . number_format($state))
                    ->sortable(),

                Tables\Columns\TextColumn::make('profit_platinum')
                    ->label('Profit Platinum')
                    ->formatStateUsing(fn($state) => appCurrency() . ' ' . number_format($state))
                    ->sortable(),

                Tables\Columns\TextColumn::make('profit_reseller')
                    ->label('Profit Reseller')
                    ->formatStateUsing(fn($state) => appCurrency() . ' ' . number_format($state))
                    ->sortable(),

                Tables\Columns\TextColumn::make('profit_guest_pct')
                    ->label('% Guest')
                    ->getStateUsing(fn($record) => $record->seller_price > 0 ? round(($record->profit_guest / $record->seller_price) * 100, 2) . '%' : '0%'),

                Tables\Columns\TextColumn::make('profit_basic_pct')
                    ->label('% Basic')
                    ->getStateUsing(fn($record) => $record->seller_price > 0 ? round(($record->profit / $record->seller_price) * 100, 2) . '%' : '0%'),

                Tables\Columns\TextColumn::make('profit_gold_pct')
                    ->label('% Gold')
                    ->getStateUsing(fn($record) => $record->seller_price > 0 ? round(($record->profit_gold / $record->seller_price) * 100, 2) . '%' : '0%'),

                Tables\Columns\TextColumn::make('profit_platinum_pct')
                    ->label('% Platinum')
                    ->getStateUsing(fn($record) => $record->seller_price > 0 ? round(($record->profit_platinum / $record->seller_price) * 100, 2) . '%' : '0%'),

                Tables\Columns\TextColumn::make('profit_reseller_pct')
                    ->label('% Reseller')
                    ->getStateUsing(fn($record) => $record->seller_price > 0 ? round(($record->profit_reseller / $record->seller_price) * 100, 2) . '%' : '0%'),
                Tables\Columns\TextColumn::make('entitas_id')
                    ->label('SKU Provider')
                    ->searchable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('provider')->searchable(),
                Tables\Columns\IconColumn::make('status')->boolean(),
                Tables\Columns\IconColumn::make('locked_status')
                    ->label('Kunci')
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->paginated(25)
            ->paginationPageOptions([10, 25, 50, 100])
            ->headerActions([
                Action::make('syncProduk')
                    ->label('Sync Produk')
                    ->icon('heroicon-o-arrow-path')
                    ->color('primary')
                    ->visible(
                        config('services.providers.digiflazz') ||
                            config('services.providers.vipreseller') ||
                            config('services.providers.moogold') ||
                            config('services.providers.yigames') ||
                            config('services.providers.bostgame') ||
                            config('services.providers.excellstore') ||
                            config('services.providers.tokovoucher') ||
                            config('services.providers.tokofrans')  ||
                            config('services.providers.uniplay') ||
                            config('services.providers.nvdstore') ||
                            config('services.providers.gamezone') ||
                            config('services.providers.mytopupku') ||
                            config('services.providers.rezzxtools') ||
                            config('services.providers.vipbestmods') ||
                            config('services.providers.fluorite')
                    )
                    ->form([
                        Select::make('provider')
                            ->label('Pilih Provider')
                            ->required()
                            ->options(array_filter([
                                'Digiflazz'   => config('services.providers.digiflazz')   ? 'Digiflazz'   : null,
                                'vipreseller' => config('services.providers.vipreseller') ? 'VIP Reseller' : null,
                                'Moogold'     => config('services.providers.moogold')     ? 'Moogold'     : null,
                                'yigames'     => config('services.providers.yigames')     ? 'YIGames'     : null,
                                'bostgame'    => config('services.providers.bostgame')    ? 'BostGame'    : null,
                                'excellstore' => config('services.providers.excellstore') ? 'ExcellStore' : null,
                                'tokovoucher' => config('services.providers.tokovoucher') ? 'Tokovoucher' : null,
                                'tokofrans' => config('services.providers.tokofrans') ? 'Tokofrans' : null,
                                'uniplay'     => config('services.providers.uniplay') ? 'UniPlay' : null,
                                'nvdstore'    => config('services.providers.nvdstore')    ? 'NVDSTORE'    : null,
                                'gamezone'    => config('services.providers.gamezone')    ? 'GamezoneShop' : null,
                                'butterflyshop' => config('services.providers.butterflyshop') ? 'Butterflyshop' : null,
                                'mytopupku'   => config('services.providers.mytopupku')   ? 'MYTOPUPKU'   : null,
                                'rezzxtools'  => config('services.providers.rezzxtools')  ? 'RezzxTools'  : null,
                                'vipbestmods' => config('services.providers.vipbestmods') ? 'VipBestMods' : null,
                                'fluorite'    => config('services.providers.fluorite')    ? 'Fluorite'    : null,
                            ])),
                        Select::make('mode')
                            ->label('Mode Sync')
                            ->required()
                            ->default('update')
                            ->options([
                                'update' => '🔄 Update Harga (produk yang sudah ada)',
                                'create' => '➕ Create + Update (buat baru & update harga)',
                            ])
                            ->helperText('Pilih "Create + Update" jika produk belum ada di database.'),
                    ])
                    ->action(function (array $data) {
                        try {
                            $command = match ($data['provider']) {
                                'Digiflazz'   => 'product:fetch-digiflazz',
                                'vipreseller' => 'product:fetch-vipreseller',
                                'Moogold'     => 'product:fetch-moogold',
                                'yigames'     => 'product:fetch-yigames',
                                'bostgame'    => 'product:fetch-bostgame',
                                'excellstore' => 'product:fetch-excellstore',
                                'tokovoucher' => 'product:fetch-tokovoucher',
                                'tokofrans'   => 'product:fetch-tokofrans',
                                'uniplay'     => 'product:fetch-uniplay',
                                'nvdstore'    => 'product:fetch-nvdstore',
                                'gamezone'    => 'product:fetch-gamezone',
                                'butterflyshop' => 'product:fetch-butterflyshop',
                                'mytopupku'   => 'product:fetch-mytopupku',
                                'rezzxtools'  => 'product:fetch-rezzxtools',
                                'vipbestmods' => 'product:fetch-vipbestmods',
                                'fluorite'    => 'product:fetch-fluorite',
                                default       => null,
                            };

                            if (!$command) {
                                Notification::make()
                                    ->title('Provider tidak dikenali')
                                    ->danger()
                                    ->send();
                                return;
                            }

                            $mode = $data['mode'] ?? 'update';

                            // Hapus cache lama supaya fetch data fresh
                            \Illuminate\Support\Facades\Cache::forget('digiflazz_pricelist');
                            \Illuminate\Support\Facades\Cache::forget('vipreseller_pricelist');
                            \Illuminate\Support\Facades\Cache::forget('moogold_pricelist');

                            if ($mode === 'create') {
                                // Create dulu (buat produk baru)
                                Artisan::call($command, ['mode' => 'create']);
                                // Lalu update harga semua
                                Artisan::call($command, ['mode' => 'update']);
                            } else {
                                Artisan::call($command, ['mode' => 'update']);
                            }

                            $output = Artisan::output();
                            $modeLabel = $mode === 'create' ? 'Create + Update' : 'Update';
                            $productCount = Product::where('provider', $data['provider'])->count();

                            Notification::make()
                                ->title('Sync Selesai ✅')
                                ->body("Provider: {$data['provider']} ({$modeLabel})\nTotal produk di DB: {$productCount}\n{$output}")
                                ->success()
                                ->send();
                        } catch (\Exception $e) {

                            Notification::make()
                                ->title('Gagal Sync')
                                ->body('Kesalahan: ' . $e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                Action::make('createOnlyNvdstore')
                    ->label('Create Only NVDSTORE')
                    ->icon('heroicon-o-plus')
                    ->color('success')
                    ->visible(config('services.providers.nvdstore'))
                    ->form([
                        Select::make('brands')
                            ->label('Pilih Brand (Kategori Game)')
                            ->multiple()
                            ->searchable()
                            ->required()
                            ->options(function () {
                                try {
                                    $json = app(\App\Http\Controllers\ProductNvdstoreController::class)
                                        ->getAvailableBrands()
                                        ->getData(true);

                                    if (!($json['status'] ?? false)) {
                                        return [];
                                    }

                                    return collect($json['brands'])
                                        ->filter(fn($b) => filled($b))
                                        ->mapWithKeys(fn($b) => [$b => $b])
                                        ->toArray();
                                } catch (\Throwable $e) {
                                    return [];
                                }
                            }),
                    ])
                    ->action(function (array $data) {
                        try {
                            Artisan::call('product:fetch-nvdstore', [
                                'mode' => 'create',
                                '--brands' => implode(',', $data['brands']),
                            ]);

                            Notification::make()
                                ->title('Sukses')
                                ->body('Produk NVDSTORE berhasil dibuat untuk brand yang dipilih.')
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Gagal')
                                ->body('Gagal create produk NVDSTORE: ' . $e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                Action::make('createOnlyUniPlay')
                    ->label('Create Produk UniPlay')
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->visible(config('services.providers.uniplay'))
                    ->form([
                        Select::make('type')
                            ->label('Jenis Produk UniPlay')
                            ->required()
                            ->reactive()
                            ->options([
                                'dtu'     => 'DTU (Direct Top Up)',
                                'voucher' => 'Voucher',
                            ])
                            ->afterStateUpdated(function (callable $set) {
                                $set('entitas_names', []);
                            }),

                        Select::make('entitas_names')
                            ->label('Pilih Game')
                            ->multiple()
                            ->searchable()
                            ->required()
                            ->options(function (callable $get) {

                                $type = $get('type') ?? null;
                                if (!$type) return [];

                                try {
                                    $routeName = $type === 'voucher'
                                        ? 'uniplay.voucher.list'
                                        : 'uniplay.dtu.list';

                                    $res  = Http::timeout(60)->get(route($routeName));
                                    $json = $res->json();

                                    if (!($json['status'] ?? false)) return [];

                                    /**
                                     * response list:
                                     * [ entitas_id => entitas_name ]
                                     *
                                     * kita balik jadi:
                                     * [ entitas_name => entitas_name ]
                                     * supaya yang dikirim ke fetch pakai entitas_names[]
                                     */
                                    $data = $json['data'] ?? [];

                                    return collect($data)
                                        ->filter()
                                        ->mapWithKeys(fn($name, $id) => [$name => $name])
                                        ->toArray();
                                } catch (\Throwable $e) {
                                    return [];
                                }
                            }),
                    ])
                    ->action(function (array $data) {

                        try {
                            $type  = $data['type'] ?? null;
                            $names = $data['entitas_names'] ?? [];

                            if (!$type || empty($names)) {
                                Notification::make()
                                    ->title('Field belum lengkap')
                                    ->danger()
                                    ->send();
                                return;
                            }

                            // 🔥 Kirim entitas_names agar pasti match
                            $res = Http::timeout(300)->get(url('/uniplay/fetch'), [
                                'type'          => $type,
                                'entitas_names' => $names,
                            ]);

                            $json = $res->json();

                            if (!($json['status'] ?? false)) {
                                Notification::make()
                                    ->title('Gagal Create Produk UniPlay')
                                    ->body($json['message'] ?? 'Response UniPlay gagal')
                                    ->danger()
                                    ->send();
                                return;
                            }

                            Notification::make()
                                ->title('✅ Sukses Create UniPlay')
                                ->body("Created: " . ($json['created'] ?? 0) . " | Updated: " . ($json['updated'] ?? 0))
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Gagal Create Produk UniPlay')
                                ->body('Kesalahan: ' . $e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),




                Action::make('syncTokovoucher')
                    ->label('Create Produk Tokovoucher')
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->modalHeading('Sinkronisasi Produk Tokovoucher')
                    ->visible(config('services.providers.tokovoucher'))
                    ->form([
                        // 🔹 1. Pilih kategori
                        Select::make('category_id')
                            ->label('Pilih Kategori Produk')
                            ->placeholder('Pilih kategori (contoh: Topup Game, Voucher Game, dll)')
                            ->required()
                            ->searchable()
                            ->reactive()
                            ->options(function () {
                                try {
                                    $res = Http::get(route('tokovoucher.categories'));
                                    $json = $res->json();

                                    if (($json['status'] ?? 0) == 1 && isset($json['data'])) {
                                        return collect($json['data'])
                                            ->mapWithKeys(fn($item) => [$item['id'] => $item['nama']])
                                            ->toArray();
                                    }

                                    return [];
                                } catch (\Throwable $e) {
                                    return [];
                                }
                            })
                            ->afterStateUpdated(fn(callable $set) => [
                                $set('operator_id', null),
                                $set('jenis_id', null),
                            ]),

                        // 🔹 2. Pilih operator (game)
                        Select::make('operator_id')
                            ->label('Pilih Game / Operator')
                            ->placeholder('Pilih operator game...')
                            ->required()
                            ->searchable()
                            ->reactive()
                            ->options(function (callable $get) {
                                try {
                                    $categoryId = $get('category_id');
                                    if (!$categoryId) return [];
                                    $res = Http::get(route('tokovoucher.operators'), [
                                        'category_id' => $categoryId,
                                    ]);
                                    $json = $res->json();
                                    if (($json['status'] ?? 0) == 1 && isset($json['data'])) {
                                        return collect($json['data'])
                                            ->mapWithKeys(fn($item) => [$item['id'] => $item['nama']])
                                            ->toArray();
                                    }
                                    return [];
                                } catch (\Throwable $e) {
                                    return [];
                                }
                            })
                            ->afterStateUpdated(fn(callable $set) => $set('jenis_id', null)),


                        Select::make('jenis_id')
                            ->label('Pilih Jenis Produk')
                            ->multiple()
                            ->required()
                            ->searchable()
                            ->options(function (callable $get) {
                                try {
                                    $operatorId = $get('operator_id');
                                    if (!$operatorId) return [];
                                    $res = Http::get(route('tokovoucher.jenis'), ['operator_id' => $operatorId]);
                                    $json = $res->json();
                                    if (($json['status'] ?? 0) == 1 && isset($json['data'])) {
                                        return collect($json['data'])
                                            ->mapWithKeys(fn($item) => [$item['id'] => $item['nama']])
                                            ->toArray();
                                    }
                                    return [];
                                } catch (\Throwable $e) {
                                    return [];
                                }
                            }),
                    ])
                    ->action(function (array $data) {
                        try {
                            $categoryId = $data['category_id'] ?? null;
                            $operatorId = $data['operator_id'] ?? null;
                            $jenisList  = $data['jenis_id'] ?? [];

                            if (!$categoryId || !$operatorId || empty($jenisList)) {
                                Notification::make()
                                    ->title('Semua field wajib diisi.')
                                    ->danger()
                                    ->send();
                                return;
                            }

                            foreach ($jenisList as $jenisId) {
                                Artisan::call('product:fetch-tokovoucher', [
                                    'mode' => 'create',
                                    '--operator_id' => $operatorId,
                                    '--jenis_id'    => $jenisId,
                                ]);
                            }

                            Notification::make()
                                ->title('✅ Sinkronisasi Selesai')
                                ->body('Produk Tokovoucher berhasil disinkronisasi.')
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Gagal Sinkronisasi')
                                ->body('Kesalahan sistem: ' . $e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                Action::make('createOnlyTokofrans')
                    ->label('Create Only Tokofrans')
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->visible(config('services.providers.tokofrans'))
                    ->form([
                        Select::make('brands')
                            ->label('Pilih Brand (Kategori Game)')
                            ->multiple()
                            ->searchable()
                            ->required()
                            ->options(function () {
                                try {
                                    $response = Http::get(route('tokofrans.brands'));
                                    $json = $response->json();

                                    if (!($json['status'] ?? false)) {
                                        return [];
                                    }

                                    return collect($json['brands'])
                                        ->filter(fn($b) => filled($b))
                                        ->mapWithKeys(fn($b) => [$b => $b])
                                        ->toArray();
                                } catch (\Throwable $e) {
                                    return [];
                                }
                            }),
                    ])
                    ->action(function (array $data) {
                        try {
                            Artisan::call('product:fetch-tokofrans', [
                                'mode' => 'create',
                                '--brands' => implode(',', $data['brands']),
                            ]);

                            Notification::make()
                                ->title('Sukses')
                                ->body('Produk Tokofrans berhasil dibuat untuk brand yang dipilih.')
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Gagal')
                                ->body('Gagal create produk Tokofrans: ' . $e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),


                Action::make('createOnlyDigiflazz')
                    ->label('Create Only Digiflazz')
                    ->icon('heroicon-o-plus')
                    ->color('success')
                    ->visible(config('services.providers.digiflazz'))
                    ->form([
                        Select::make('brands')
                            ->label('Pilih Brand (Game)')
                            ->multiple()
                            ->searchable()
                            ->required()
                            ->options(function () {
                                try {
                                    $response = Http::get(route('digiflazz.brands'));

                                    $json = $response->json();

                                    if (!($json['status'] ?? false)) {
                                        return [];
                                    }

                                    return collect($json['brands'])
                                        ->filter(fn($b) => filled($b))
                                        ->mapWithKeys(fn($b) => [$b => $b])
                                        ->toArray();
                                } catch (\Throwable $e) {
                                    return [];
                                }
                            }),
                    ])
                    ->action(function (array $data) {
                        try {
                            Artisan::call('product:fetch-digiflazz', [
                                'mode' => 'create',
                                '--brands' => implode(',', $data['brands']),
                            ]);

                            Notification::make()
                                ->title('Sukses')
                                ->body('Produk Digiflazz berhasil dibuat untuk brand yang dipilih.')
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Gagal')
                                ->body('Gagal create produk Digiflazz: ' . $e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                Action::make('createOnlyVip')
                    ->label('Create Only VIP Reseller')
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->visible(config('services.providers.vipreseller'))
                    ->form([
                        Select::make('source')
                            ->label('Jenis Produk')
                            ->options([
                                'game'    => 'Game',
                                'prepaid' => 'Prepaid',
                            ])
                            ->required()
                            ->reactive(),

                        Select::make('brands')
                            ->label('Pilih Brand')
                            ->multiple()
                            ->searchable()
                            ->required()
                            ->reactive()
                            ->options(function (callable $get) {
                                try {
                                    $source = $get('source') ?? 'game';
                                    $response = $source === 'prepaid'
                                        ? Http::get(route('vipreseller.prepaid.brands'))
                                        : Http::get(route('vipreseller.brands'));

                                    $json = $response->json();

                                    if (!($json['status'] ?? false)) {
                                        return [];
                                    }

                                    return collect($json['brands'])
                                        ->filter(fn($b) => filled($b))
                                        ->mapWithKeys(fn($b) => [$b => $b])
                                        ->toArray();
                                } catch (\Throwable $e) {
                                    return [];
                                }
                            }),
                    ])
                    ->modalSubmitActionLabel('Submit')
                    ->action(function (array $data) {
                        try {
                            // Jalankan command
                            Artisan::call('product:fetch-vipreseller', [
                                'mode'     => 'create',
                                '--brands' => implode(',', $data['brands']),
                                '--source' => $data['source'],
                            ]);

                            Notification::make()
                                ->title('Sukses')
                                ->body('Produk VIP Reseller (' . ucfirst($data['source']) . ') berhasil dibuat untuk brand yang dipilih.')
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Gagal')
                                ->body('Gagal create produk VIP Reseller: ' . $e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),



                Action::make('createOnlyBostGame')
                    ->label('Create Only BostGame')
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->visible(config('services.providers.bostgame'))
                    ->form([
                        Select::make('brands')
                            ->label('Pilih Brand (Kategori Game)')
                            ->multiple()
                            ->searchable()
                            ->required()
                            ->options(function () {
                                try {
                                    $response = Http::get(route('bostgame.brands'));
                                    $json = $response->json();

                                    if (!($json['status'] ?? false)) {
                                        return [];
                                    }

                                    return collect($json['brands'])
                                        ->filter(fn($b) => filled($b))
                                        ->mapWithKeys(fn($b) => [$b => $b])
                                        ->toArray();
                                } catch (\Throwable $e) {
                                    return [];
                                }
                            }),
                    ])
                    ->action(function (array $data) {
                        try {
                            Artisan::call('product:fetch-bostgame', [
                                'mode' => 'create',
                                '--brands' => implode(',', $data['brands']),
                            ]);

                            Notification::make()
                                ->title('Sukses')
                                ->body('Produk BostGame berhasil dibuat untuk brand yang dipilih.')
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Gagal')
                                ->body('Gagal create produk BostGame: ' . $e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),


                Action::make('createOnlyYigames')
                    ->label('Create Only YIGames')
                    ->icon('heroicon-o-plus')
                    ->color('success')
                    ->visible(config('services.providers.yigames'))
                    ->form([
                        Select::make('brands')
                            ->label('Pilih Brand (Kategori Game)')
                            ->multiple()
                            ->searchable()
                            ->required()
                            ->options(function () {
                                try {
                                    $response = Http::get(route('yigames.brands')); // ✅ route kita nanti buat di web.php
                                    $json = $response->json();

                                    if (!($json['status'] ?? false)) {
                                        return [];
                                    }

                                    return collect($json['brands'])
                                        ->filter(fn($b) => filled($b))
                                        ->mapWithKeys(fn($b) => [$b => $b])
                                        ->toArray();
                                } catch (\Throwable $e) {
                                    return [];
                                }
                            }),
                    ])
                    ->action(function (array $data) {
                        try {
                            Artisan::call('product:fetch-yigames', [
                                'mode' => 'create',
                                '--brands' => implode(',', $data['brands']),
                            ]);

                            Notification::make()
                                ->title('Sukses')
                                ->body('Produk YIGames berhasil dibuat untuk brand yang dipilih.')
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Gagal')
                                ->body('Gagal create produk YIGames: ' . $e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                Action::make('createOnlyMoogold')
                    ->label('Create Only Moogold')
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->visible(config('services.providers.moogold'))
                    ->form([
                        Select::make('category_id')
                            ->label('Pilih Category')
                            ->required()
                            ->options(function () {
                                try {
                                    $res = Http::get(route('moogold.categories'));
                                    $json = $res->json();

                                    if (!($json['status'] ?? false)) return [];
                                    return $json['categories'];
                                } catch (\Throwable $e) {
                                    return [];
                                }
                            })
                            ->reactive(),

                        Select::make('products')
                            ->label('Pilih Produk')
                            ->multiple()
                            ->searchable()
                            ->required()
                            ->options(function (callable $get) {
                                try {
                                    $catId = $get('category_id');
                                    if (!$catId) return [];

                                    $res = Http::get(route('moogold.products.byCategory'), [
                                        'category_id' => $catId
                                    ]);
                                    $json = $res->json();

                                    if (!($json['status'] ?? false)) return [];
                                    return $json['products'];
                                } catch (\Throwable $e) {
                                    return [];
                                }
                            }),
                    ])
                    ->action(function (array $data) {
                        try {
                            Artisan::call('product:fetch-moogold', [
                                'mode'        => 'create',
                                '--category_id' => $data['category_id'],
                                '--product_id'  => implode(',', $data['products']),
                            ]);

                            Notification::make()
                                ->title('Sukses')
                                ->body('Produk Moogold berhasil dibuat untuk category & produk yang dipilih.')
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Gagal')
                                ->body('Gagal create produk Moogold: ' . $e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('createOnlyExcellStore')
                    ->label('Create Only ExcellStore')
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->visible(config('services.providers.excellstore'))
                    ->form([
                        Select::make('brands')
                            ->label('Pilih Brand (Kategori Game)')
                            ->multiple()
                            ->searchable()
                            ->required()
                            ->options(function () {
                                try {
                                    $response = Http::get(route('excellstore.brands'));
                                    $json = $response->json();

                                    if (!($json['status'] ?? false)) {
                                        return [];
                                    }

                                    return collect($json['brands'])
                                        ->filter(fn($b) => filled($b))
                                        ->mapWithKeys(fn($b) => [$b => $b])
                                        ->toArray();
                                } catch (\Throwable $e) {
                                    return [];
                                }
                            }),
                    ])
                    ->action(function (array $data) {
                        try {
                            Artisan::call('product:fetch-excellstore', [
                                'mode' => 'create',
                                '--brands' => implode(',', $data['brands']),
                            ]);

                            Notification::make()
                                ->title('Sukses')
                                ->body('Produk ExcellStore berhasil dibuat untuk brand yang dipilih.')
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Gagal')
                                ->body('Gagal create produk ExcellStore: ' . $e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                // ===================== GAMEZONE SHOP =====================
                Action::make('createOnlyGamezone')
                    ->label('Create Only GamezoneShop')
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->visible(config('services.providers.gamezone'))
                    ->form([
                        Select::make('kategori')
                            ->label('Pilih Kategori / Game')
                            ->multiple()
                            ->searchable()
                            ->required()
                            ->helperText('Kosongkan untuk import semua kategori.')
                            ->options(function () {
                                try {
                                    $response = Http::get(route('gamezone.kategori'));
                                    $json = $response->json();

                                    if (!($json['status'] ?? false)) {
                                        return [];
                                    }

                                    return collect($json['kategori'])
                                        ->filter(fn($k) => filled($k))
                                        ->mapWithKeys(fn($k) => [$k => $k])
                                        ->toArray();
                                } catch (\Throwable $e) {
                                    return [];
                                }
                            }),
                    ])
                    ->action(function (array $data) {
                        try {
                            $kategori = $data['kategori'] ?? [];
                            Artisan::call('product:fetch-gamezone', array_filter([
                                'mode'       => 'create',
                                '--kategori' => !empty($kategori) ? implode(',', $kategori) : null,
                            ]));

                            Notification::make()
                                ->title('Sukses ✅')
                                ->body('Produk GamezoneShop berhasil dibuat.')
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Gagal')
                                ->body('Gagal create produk Gamezone: ' . $e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                Action::make('resetProduk')
                    ->label('Reset Produk')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('⚠️ Reset Database Produk')
                    ->modalDescription('Aksi ini akan MENGHAPUS produk. Pastikan kamu tahu apa yang dilakukan!')
                    ->form([
                        Select::make('scope')
                            ->label('Hapus Produk')
                            ->required()
                            ->options([
                                'all'          => '🔴 SEMUA PRODUK (hati-hati!)',
                                'Digiflazz'    => 'Digiflazz saja',
                                'vipreseller'  => 'VIP Reseller saja',
                                'moogold'      => 'Moogold saja',
                                'yigames'      => 'YIGames saja',
                                'bostgame'     => 'BostGame saja',
                                'excellstore'  => 'ExcellStore saja',
                                'tokovoucher'  => 'Tokovoucher saja',
                                'tokofrans'    => 'Tokofrans saja',
                                'uniplay'      => 'UniPlay saja',
                                'nvdstore'     => 'NVDSTORE saja',
                                'gamezone'     => 'GamezoneShop saja',
                                'butterflyshop' => 'Butterflyshop saja',
                            ]),
                        Forms\Components\TextInput::make('confirm')
                            ->label('Ketik "RESET" untuk konfirmasi')
                            ->required()
                            ->rules(['in:RESET']),
                    ])
                    ->action(function (array $data) {
                        if ($data['confirm'] !== 'RESET') {
                            Notification::make()
                                ->title('Konfirmasi salah')
                                ->body('Ketik "RESET" untuk melanjutkan.')
                                ->danger()
                                ->send();
                            return;
                        }

                        try {
                            if ($data['scope'] === 'all') {
                                $count = Product::count();

                                // Hapus data terkait dulu
                                \DB::table('product_promotions')->delete();
                                \DB::statement('SET FOREIGN_KEY_CHECKS=0;');
                                Product::truncate();
                                \DB::statement('SET FOREIGN_KEY_CHECKS=1;');

                                $label = 'SEMUA';
                            } else {
                                $productIds = Product::where('provider', $data['scope'])->pluck('id');
                                $count = $productIds->count();

                                // Hapus promo terkait dulu
                                \DB::table('product_promotions')->whereIn('product_id', $productIds)->delete();
                                Product::where('provider', $data['scope'])->delete();

                                $label = $data['scope'];
                            }

                            Notification::make()
                                ->title('Reset Berhasil 🗑️')
                                ->body("Berhasil menghapus {$count} produk ({$label}).")
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Gagal Reset')
                                ->body('Kesalahan: ' . $e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

            ])

            ->filters([
                Tables\Filters\SelectFilter::make('provider')
                    ->label('Filter Provider')
                    ->options(function () {
                        return array_filter([
                            'Digiflazz'   => config('services.providers.digiflazz')   ? 'Digiflazz'   : null,
                            'vipreseller' => config('services.providers.vipreseller') ? 'VIP Reseller' : null,
                            'Moogold'     => config('services.providers.moogold')     ? 'Moogold'     : null,
                            'yigames'     => config('services.providers.yigames')     ? 'YIGames'     : null,
                            'bostgame'    => config('services.providers.bostgame')    ? 'BostGame'    : null,
                            'excellstore' => config('services.providers.excellstore') ? 'ExcellStore' : null,
                            'tokovoucher' => config('services.providers.tokovoucher') ? 'Tokovoucher' : null,
                            'nvdstore'    => config('services.providers.nvdstore')    ? 'NVDSTORE'    : null,
                            'gamezone'    => config('services.providers.gamezone')    ? 'GamezoneShop' : null,
                            'butterflyshop' => config('services.providers.butterflyshop') ? 'Butterflyshop' : null,
                        ]);
                    })
                    ->searchable(),
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        1 => 'Aktif',
                        0 => 'Non Aktif',
                    ])
                    ->placeholder('Semua'),
            ])

            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Action::make('toggleStatus')
                    ->label(fn ($record) => $record->status ? 'Nonaktifkan' : 'Aktifkan')
                    ->icon(fn ($record) => $record->status ? 'heroicon-o-x-circle' : 'heroicon-o-check-circle')
                    ->color(fn ($record) => $record->status ? 'warning' : 'success')
                    ->requiresConfirmation()
                    ->modalHeading(fn ($record) => $record->status ? 'Nonaktifkan Produk' : 'Aktifkan Produk')
                    ->modalDescription(fn ($record) => $record->status
                        ? 'Produk "' . $record->title . '" akan disembunyikan dari toko (status non-aktif).'
                        : 'Produk "' . $record->title . '" akan ditampilkan kembali di toko (status aktif).')
                    ->action(function ($record) {
                        $record->update(['status' => $record->status ? 0 : 1]);

                        Notification::make()
                            ->title($record->status ? 'Produk diaktifkan' : 'Produk dinonaktifkan')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    BulkAction::make('set_category')
                        ->label('Set Kategori')
                        ->icon('heroicon-o-tag')
                        ->form([
                            Select::make('category')
                                ->label('Pilih Kategori')
                                ->options(
                                    ProductCategory::all()
                                        ->mapWithKeys(function ($cat) {
                                            // Label: "Special Items (Mobile Legends Indonesia)"
                                            $label = $cat->title;

                                            if (!empty($cat->game)) {
                                                $label .= " ({$cat->game})";
                                            }

                                            return [$cat->id => $label];
                                        })
                                        ->toArray()
                                )
                                ->searchable()
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data) {
                            /** @var \App\Models\Product $record */
                            foreach ($records as $record) {
                                $record->update(['category' => $data['category']]);
                            }
                            Notification::make()
                                ->title('Kategori berhasil diperbarui')
                                ->success()
                                ->send();
                        })
                        ->requiresConfirmation()
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('upload_image')
                        ->label('Upload Gambar')
                        ->icon('heroicon-o-photo')
                        ->form([
                            Forms\Components\FileUpload::make('image')
                                ->label('Pilih Gambar')
                                ->image()
                                ->disk('public')
                                ->directory('product')
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data) {
                            /** @var \App\Models\Product $record */
                            foreach ($records as $record) {
                                $record->update(['images' => $data['image']]);
                            }
                            Notification::make()
                                ->title('Gambar berhasil diunggah ke produk terpilih')
                                ->success()->send();
                        })
                        ->requiresConfirmation()
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('lock_price')
                        ->label('🔒 Kunci Harga')
                        ->color('warning')
                        ->action(function (Collection $records) {
                            foreach ($records as $record) {
                                $record->update(['locked_status' => 1]);
                            }
                            Notification::make()
                                ->title($records->count() . ' produk dikunci')
                                ->body('Harga & status tidak akan diubah otomatis oleh sync provider.')
                                ->success()->send();
                        })
                        ->requiresConfirmation()
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('unlock_price')
                        ->label('🔓 Buka Kunci Harga')
                        ->color('gray')
                        ->action(function (Collection $records) {
                            foreach ($records as $record) {
                                $record->update(['locked_status' => 0]);
                            }
                            Notification::make()
                                ->title($records->count() . ' produk dibuka kuncinya')
                                ->body('Harga akan kembali mengikuti sync provider.')
                                ->success()->send();
                        })
                        ->requiresConfirmation()
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) Product::count();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
