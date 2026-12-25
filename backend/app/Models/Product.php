<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', //"id": "5343DSD3433DDXXX==",
        'images',
        'title', //  "package": "5 Diamonds",
        'brand', // "name": "Free Fire",
        'entitas_id', //  "id": "3343DSD3433DDXXX",
        'type',
        'category',
        'seller_price', //"price": "1000"
        'profit',
        'profit_gold',
        'profit_platinum',
        'profit_reseller',
        'profit_guest',
        'profit_seller',
        'selling_price',
        'selling_price_gold',
        'selling_price_platinum',
        'selling_price_reseller',
        'selling_price_guest',
        'selling_price_seller',
        'description',
        'type_transaction',
        'provider',
        'status',
        'currency',
        'locked_status',
        'is_seller_product',
    ];

    protected $appends = [
        'game_slug',
    ];

    protected $casts = [
        'profit'                 => 'float',
        'profit_gold'            => 'float',
        'profit_platinum'        => 'float',
        'profit_reseller'        => 'float',
        'profit_guest'           => 'float',
        'profit_seller'          => 'float',
        'seller_price'           => 'integer',
        'selling_price'          => 'integer',
        'selling_price_gold'     => 'integer',
        'selling_price_platinum' => 'integer',
        'selling_price_reseller' => 'integer',
        'selling_price_guest'    => 'integer',
        'selling_price_seller'   => 'integer',
    ];

    protected static function boot()
    {
        parent::boot();

        // Auto-fill type jika kosong saat create
        static::creating(function ($product) {
            if (empty($product->type)) {
                $product->type = 'Umum';
            }
        });

        // Auto-fill type jika kosong saat update
        static::saving(function ($product) {
            if (empty($product->type)) {
                $product->type = 'Umum';
            }
        });
    }

    /* ================= RELASI ================= */

    public function categoryRelation()
    {
        return $this->belongsTo(ProductCategory::class, 'category', 'id');
    }

    public function logo()
    {
        return $this->belongsTo(ProductLogo::class, 'brand', 'brand');
    }

    public function gameByBrand()
    {
        return $this->hasOne(Game::class, 'brand', 'brand');
    }

    public function game()
    {
        return $this->belongsTo(Game::class);
    }

    public function promotions()
    {
        return $this->hasMany(ProductPromotion::class);
    }

    public function stocks()
    {
        return $this->hasMany(Stock::class);
    }

    public function availableStocks()
    {
        return $this->hasMany(Stock::class)->where('status', 'available');
    }

    public function activePromotion()
    {
        return $this->hasOne(ProductPromotion::class)
            ->active()
            ->latest('start_at');
    }

    /* ================= ACCESSORS ================= */

    public function getGameSlugAttribute()
    {
        return optional($this->gameByBrand)->slug;
    }

    public function getPromoPriceAttribute()
    {
        $activePromotion = $this->activePromotion;

        if ($activePromotion && now()->between($activePromotion->start_at, $activePromotion->end_at)) {
            return $activePromotion->promo_price;
        }

        return null;
    }

    // ✅ hanya produk promo aktif yang punya stok
    public function getStockAttribute()
    {
        $promo = $this->activePromotion;
        if ($promo && now()->between($promo->start_at, $promo->end_at)) {
            return $promo->stock ?? null; // tampil hanya kalau promo aktif
        }

        return null; // produk normal → null
    }

    // ✅ hanya produk promo aktif yang punya penggunaan stok
    public function getStockUsageAttribute()
    {
        $promo = $this->activePromotion;
        if ($promo && now()->between($promo->start_at, $promo->end_at)) {
            return $promo->stock_usage ?? null;
        }

        return null; // produk normal → null
    }

    /* ================= ROLE PRICING ================= */

    /**
     * Harga jual sesuai role.
     * Role "seller" fallback ke harga reseller bila harga seller belum diatur.
     */
    public function priceForRole(?string $role): int
    {
        $role = strtolower(trim((string) $role));

        return match ($role) {
            'seller'   => (int) ($this->selling_price_seller ?? $this->selling_price_reseller ?? $this->selling_price),
            'reseller' => (int) ($this->selling_price_reseller ?? $this->selling_price),
            'platinum' => (int) ($this->selling_price_platinum ?? $this->selling_price),
            'gold'     => (int) ($this->selling_price_gold ?? $this->selling_price),
            'basic'    => (int) $this->selling_price,
            default    => (int) (($this->selling_price_guest && $this->selling_price_guest > 0)
                ? $this->selling_price_guest
                : $this->selling_price),
        };
    }

    /**
     * Profit sesuai role. Role "seller" fallback ke profit reseller bila belum diatur.
     */
    public function profitForRole(?string $role): float
    {
        $role = strtolower(trim((string) $role));

        return (float) match ($role) {
            'seller'   => ($this->profit_seller ?? $this->profit_reseller ?? $this->profit),
            'reseller' => ($this->profit_reseller ?? $this->profit),
            'platinum' => ($this->profit_platinum ?? $this->profit),
            'gold'     => ($this->profit_gold ?? $this->profit),
            'basic'    => $this->profit,
            default    => (($this->profit_guest && $this->profit_guest > 0) ? $this->profit_guest : $this->profit),
        };
    }
}
