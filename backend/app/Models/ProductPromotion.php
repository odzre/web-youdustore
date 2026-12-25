<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;

class ProductPromotion extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'brand',
        'title',
        'promo_price',
        'start_at',
        'end_at',
        'is_active',
        'stock',
        'show_in_home',
        'stock_usage',
    ];

    protected $dates = [
        'start_at',
        'end_at',
    ];

    protected $casts = [
        'show_in_home' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where('start_at', '<=', now())
            ->where('end_at', '>=', now());
    }

    /**
     * Menandai promo telah digunakan sejumlah qty
     */
    public function useStock(int $qty = 1): void
    {
        if ($this->hasStock($qty)) {
            $this->increment('stock_usage', $qty);
        }
    }

    /**
     * Mengecek apakah stok promo masih cukup.
     */
    public function hasStock(int $qty = 1): bool
    {
        // kalau stok tak terbatas (null atau 0)
        if (is_null($this->stock) || $this->stock == 0) {
            return true;
        }

        return ($this->stock_usage + $qty) <= $this->stock;
    }

    /**
     * Hitung stok tersisa.
     */
    public function getRemainingStockAttribute(): int
    {
        if (is_null($this->stock)) return PHP_INT_MAX;
        return max(0, $this->stock - $this->stock_usage);
    }

    /**
     * Apakah promo sudah habis stoknya?
     */
    public function getIsOutOfStockAttribute(): bool
    {
        if (is_null($this->stock)) return false;
        return $this->stock_usage >= $this->stock;
    }

    /**
     * Apakah promo masih aktif berdasarkan waktu & status?
     */
    public function getIsTimeActiveAttribute(): bool
    {
        return $this->is_active
            && $this->start_at <= Carbon::now()
            && $this->end_at >= Carbon::now();
    }
}
