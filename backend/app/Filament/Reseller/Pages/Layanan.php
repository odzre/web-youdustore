<?php

namespace App\Filament\Reseller\Pages;

use App\Models\Game;
use App\Models\Product;
use App\Models\Order;
use App\Models\Setting;
use App\Models\ProductPromotion;
use App\Services\SaldoPaymentService;
use App\Services\NotificationService;
use App\Services\DigiflazzService;
use App\Services\VipResellerService;
use App\Services\MoogoldService;
use App\Services\ExcellStoreService;
use App\Services\AccountService;
use App\Services\YigamesService;
use App\Services\BostGameService;
use App\Services\TokovoucherService;
use App\Services\TokofransService;
use App\Services\UniPlayService;
use App\Services\StockService;
use App\Services\GamezoneService;
use App\Services\NvdStoreService;
use App\Services\MytopupkuService;
use App\Services\RefundService;
use Filament\Pages\Page;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class Layanan extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';
    protected static ?string $navigationLabel = 'Layanan';
    protected static ?string $title = 'Order Layanan';
    protected static string $view = 'filament.reseller.pages.layanan';
    protected static ?int $navigationSort = 2;

    // Form state
    public ?string $game_id = null;
    public ?string $product_id = null;
    public ?int $quantity = 1;

    // Data untuk daftar layanan
    public ?string $search = '';
    public array $productList = [];
    public ?string $selectedGameTitle = null;

    // Invoice transaksi yang baru berhasil
    public ?int $invoiceId = null;

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Buat Order Baru')
                ->icon('heroicon-o-plus-circle')
                ->schema([
                    Forms\Components\Select::make('game_id')
                        ->label('Pilih Game')
                        ->options(
                            Game::where('status', 1)
                                ->orderBy('title')
                                ->pluck('title', 'id')
                                ->toArray()
                        )
                        ->searchable()
                        ->required()
                        ->reactive()
                        ->afterStateUpdated(function ($state) {
                            $this->product_id = null;
                            $this->loadProductList();
                        }),

                    Forms\Components\Select::make('product_id')
                        ->label('Pilih Layanan')
                        ->options(function (Forms\Get $get) {
                            $gameId = $get('game_id');
                            if (!$gameId) return [];

                            $game = Game::find($gameId);
                            if (!$game) return [];

                            $user = Auth::user();
                            $role = $user->role ?? 'basic';

                            return $this->getProductsForGame($game)
                                ->mapWithKeys(function ($product) use ($role) {
                                    $price = $this->getPriceForRole($product, $role);
                                    $label = $product->title . ' — Rp ' . number_format($price, 0, ',', '.');

                                    $availableStock = $this->getAvailableStock($product);
                                    if ($availableStock !== null) {
                                        $label .= $availableStock > 0 ? " (Stok: {$availableStock})" : ' (Stok Habis)';
                                    }

                                    return [$product->id => $label];
                                })
                                ->toArray();
                        })
                        ->searchable()
                        ->required()
                        ->reactive()
                        ->visible(fn(Forms\Get $get) => filled($get('game_id'))),

                    Forms\Components\TextInput::make('quantity')
                        ->label('Jumlah Order')
                        ->numeric()
                        ->required()
                        ->default(1)
                        ->minValue(1)
                        ->maxValue(fn (Forms\Get $get) => $this->getMaxQuantity((int) $get('product_id')))
                        ->helperText(fn (Forms\Get $get) => $this->getStockHelperText((int) $get('product_id')))
                        ->visible(fn(Forms\Get $get) => filled($get('product_id'))),
                ]),
        ]);
    }

    public function buy(): void
    {
        $user = Auth::user();

        if (!$user) {
            Notification::make()->title('Anda harus login terlebih dahulu')->danger()->send();
            return;
        }

        if (!$this->game_id || !$this->product_id) {
            Notification::make()->title('Silakan pilih game dan layanan terlebih dahulu')->danger()->send();
            return;
        }

        $game = Game::find($this->game_id);
        $product = Product::find($this->product_id);

        if (!$game || !$product) {
            Notification::make()->title('Game atau produk tidak ditemukan')->danger()->send();
            return;
        }

        $role = $user->role ?? 'basic';
        $quantity = max((int) $this->quantity, 1);

        if (!$game->allow_multi_quantity && $quantity > 1) {
            Notification::make()->title('Game ini hanya mendukung 1x per transaksi')->danger()->send();
            return;
        }

        // VipBestMods: API membatasi maksimal 5 key per pembelian
        if (strtolower($product->provider ?? '') === 'vipbestmods' && $quantity > 5) {
            Notification::make()
                ->title('Maksimal pembelian 5x per transaksi')
                ->danger()->send();
            return;
        }

        // ✅ Validasi stok internal (provider stock: voucher / apps premium)
        $availableStock = $this->getAvailableStock($product);

        if ($availableStock !== null) {
            if ($availableStock <= 0) {
                Notification::make()
                    ->title('Stok habis')
                    ->body('Stok layanan ini sedang kosong. Silakan pilih layanan lain.')
                    ->danger()->send();
                return;
            }

            if ($quantity > $availableStock) {
                Notification::make()
                    ->title('Stok tidak mencukupi')
                    ->body("Stok tersedia hanya {$availableStock} item. Silakan kurangi jumlah order.")
                    ->danger()->send();
                return;
            }
        }

        // Harga sesuai role
        $selling_price = $this->getPriceForRole($product, $role);
        $profit = $this->getProfitForRole($product, $role);

        // Cek promo
        $promo = $this->getActivePromo($product);

        $promoPrice = null;
        if ($promo && ($promo->stock === null || $promo->stock_usage < $promo->stock)) {
            $promoRemaining = $this->getPromoRemainingStock($promo);

            if ($promoRemaining !== null && $quantity > $promoRemaining) {
                Notification::make()
                    ->title('Melebihi stok promo')
                    ->body("Stok promo tersisa {$promoRemaining} item. Silakan kurangi jumlah order.")
                    ->danger()->send();
                return;
            }

            $promoPrice = $promo->promo_price;
        }

        $productPrice = $promoPrice ?? $selling_price;
        $discountPromo = $promoPrice ? ($selling_price - $promoPrice) : 0;

        $final_price = $productPrice * $quantity;

        // Cek saldo
        if ($final_price > $user->saldo) {
            Notification::make()
                ->title('Saldo tidak mencukupi')
                ->body('Saldo Anda: Rp ' . number_format($user->saldo, 0, ',', '.') . ' — Harga: Rp ' . number_format($final_price, 0, ',', '.'))
                ->danger()->send();
            return;
        }

        $prefix = Setting::where('key', 'general.order_prefix')->value('value') ?? 'NVD';
        $orderId = strtoupper($prefix) . 'TRX' . now()->format('dmyHis') . rand(100, 999);

        try {
            $saldoService = new SaldoPaymentService();
            $result = $saldoService->process(
                $user,
                $orderId,
                $game,
                $product,
                $final_price,
                0, // fee
                0, // discount voucher
                null, // voucher
                null, // voucher code
                $profit,
                null, // id_game (bisa kosong dari panel reseller)
                null, // server_game
                null, // nickname
                $user->email,
                $user->phone_number ?? '',
                null, // custom inputs
                request(),
                $quantity
            );

            if (!$result['success']) {
                Notification::make()->title('Gagal')->body($result['message'] ?? 'Transaksi gagal')->danger()->send();
                return;
            }

            $order = $result['order'];

            event(new \App\Events\PaymentStatusUpdated($order));
            event(new \App\Events\BuyStatusUpdated($order));

            // Dispatch to provider
            $this->dispatchToProvider($order);

            $order->refresh();
            $this->invoiceId = $order->id;

            // Notifikasi
            app(NotificationService::class)->paidBySaldo($order);

            Notification::make()
                ->title('Order berhasil!')
                ->body("Order ID: {$orderId} — {$product->title} x{$quantity}")
                ->success()->send();

            // Reset form
            $this->reset(['product_id', 'quantity']);
            $this->quantity = 1;

        } catch (\Throwable $e) {
            Log::error("❌ [RESELLER ORDER] Error: " . $e->getMessage());
            Notification::make()
                ->title('Terjadi kesalahan')
                ->body($e->getMessage())
                ->danger()->send();
        }
    }

    private function dispatchToProvider(Order $order): void
    {
        try {
            app(\App\Services\OrderProviderDispatcher::class)->dispatch($order);
        } catch (\Throwable $e) {
            Log::error("❌ [RESELLER ORDER] Provider gagal [{$order->order_id}]: " . $e->getMessage());

            $order->update([
                'buy_status' => 'Gagal',
                'df_message' => $e->getMessage(),
            ]);

            // Refund saldo karena provider gagal
            app(RefundService::class)->refund($order, 'Refund otomatis: provider gagal (reseller panel)');
        }
    }

    /**
     * Load product list untuk tabel daftar layanan
     */
    public function loadProductList(): void
    {
        if (!$this->game_id) {
            $this->productList = [];
            $this->selectedGameTitle = null;
            return;
        }

        $game = Game::find($this->game_id);
        if (!$game) {
            $this->productList = [];
            return;
        }

        $this->selectedGameTitle = $game->title;
        $user = Auth::user();
        $role = $user->role ?? 'basic';

        $this->productList = $this->getProductsForGame($game)
            ->map(function ($product) use ($role) {
                $price = $this->getPriceForRole($product, $role);

                // Cek promo
                $promo = $this->getActivePromo($product);

                $promoPrice = null;
                if ($promo && ($promo->stock === null || $promo->stock_usage < $promo->stock)) {
                    $promoPrice = $promo->promo_price;
                }

                $availableStock = $this->getAvailableStock($product);

                return [
                    'id'        => $product->id,
                    'code'      => $product->code,
                    'title'     => $product->title,
                    'category'  => $product->categoryRelation?->title ?? '-',
                    'price'     => $promoPrice ?? $price,
                    'original_price' => $promoPrice ? $price : null,
                    'is_promo'  => $promoPrice !== null,
                    'status'    => $product->status,
                    'stock_available' => $availableStock,
                    'is_out_of_stock' => $availableStock !== null && $availableStock <= 0,
                ];
            })
            ->toArray();
    }

    /**
     * Ambil produk-produk untuk game tertentu
     */
    private function getProductsForGame(Game $game)
    {
        return Product::with('categoryRelation')
            ->where(function ($query) use ($game) {
                $brands = $game->brands ?? [];
                if (!empty($brands)) {
                    $query->whereIn('brand', $brands);
                } else {
                    $query->where('brand', $game->brand);
                }
            })
            ->where('status', 1)
            ->orderBy('selling_price', 'asc')
            ->get();
    }

    /**
     * Ambil harga sesuai role user
     */
    private function getPriceForRole(Product $product, string $role): float
    {
        return (float) match (strtolower($role)) {
            'seller'   => $product->selling_price_seller ?? $product->selling_price_reseller ?? $product->selling_price,
            'platinum' => $product->selling_price_platinum ?? $product->selling_price,
            'reseller' => $product->selling_price_reseller ?? $product->selling_price,
            'gold'     => $product->selling_price_gold ?? $product->selling_price,
            default    => $product->selling_price,
        };
    }

    /**
     * Ambil profit sesuai role user
     */
    private function getProfitForRole(Product $product, string $role): float
    {
        return (float) match (strtolower($role)) {
            'seller'   => $product->profit_seller ?? $product->profit_reseller ?? $product->profit,
            'platinum' => $product->profit_platinum ?? $product->profit,
            'reseller' => $product->profit_reseller ?? $product->profit,
            'gold'     => $product->profit_gold ?? $product->profit,
            default    => $product->profit,
        };
    }

    /**
     * Ambil stok internal yang tersedia untuk produk provider stock.
     * Mengembalikan null jika produk bukan produk berbasis stok internal.
     */
    private function getAvailableStock(?Product $product): ?int
    {
        if (!$product || strtolower($product->provider ?? '') !== 'stock') {
            return null;
        }

        if (!in_array($product->type_transaction, ['voucher', 'apps_premium'], true)) {
            return null;
        }

        return $product->availableStocks()
            ->where('type', $product->type_transaction)
            ->count();
    }

    /**
     * Promo aktif untuk produk pada waktu sekarang.
     */
    private function getActivePromo(Product $product): ?ProductPromotion
    {
        $now = now();

        return ProductPromotion::where('product_id', $product->id)
            ->where('is_active', true)
            ->where('start_at', '<=', $now)
            ->where('end_at', '>=', $now)
            ->first();
    }

    /**
     * Sisa stok promo. Null jika promo tidak membatasi stok.
     */
    private function getPromoRemainingStock(?ProductPromotion $promo): ?int
    {
        if (!$promo || $promo->stock === null) {
            return null;
        }

        return max(0, (int) $promo->stock - (int) $promo->stock_usage);
    }

    /**
     * Batas maksimal jumlah order berdasarkan stok internal & stok promo.
     */
    private function getMaxQuantity(int $productId): ?int
    {
        $product = Product::find($productId);
        if (!$product) {
            return 100;
        }

        $availableStock = $this->getAvailableStock($product);

        // Stok internal habis — tetap izinkan submit agar buy() memberi pesan jelas.
        if ($availableStock !== null && $availableStock <= 0) {
            return 1;
        }

        $limits = array_filter([
            $availableStock,
            $this->getPromoRemainingStock($this->getActivePromo($product)),
        ], fn ($value) => $value !== null && $value > 0);

        return $limits ? min($limits) : 100;
    }

    /**
     * Teks bantuan stok pada input jumlah order.
     */
    private function getStockHelperText(int $productId): ?string
    {
        $product = Product::find($productId);
        if (!$product) {
            return null;
        }

        $availableStock = $this->getAvailableStock($product);

        if ($availableStock !== null) {
            return $availableStock > 0
                ? "Stok tersedia: {$availableStock}"
                : 'Stok habis';
        }

        $promoRemaining = $this->getPromoRemainingStock($this->getActivePromo($product));

        if ($promoRemaining !== null) {
            return "Stok promo tersisa: {$promoRemaining}";
        }

        return null;
    }

    /**
     * Computed property: filtered product list by search
     */
    public function getFilteredProductsProperty(): array
    {
        if (empty($this->search)) {
            return $this->productList;
        }

        $search = strtolower($this->search);
        return array_filter($this->productList, function ($p) use ($search) {
            return str_contains(strtolower($p['title']), $search)
                || str_contains(strtolower($p['code']), $search)
                || str_contains(strtolower($p['category']), $search);
        });
    }

    /**
     * Computed property: invoice dari transaksi yang baru berhasil
     */
    public function getInvoiceProperty(): ?Order
    {
        if (!$this->invoiceId) {
            return null;
        }

        return Order::where('id', $this->invoiceId)
            ->where('user_id', Auth::id())
            ->where('buy_status', 'Sukses')
            ->first();
    }
}
