<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Stock extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'type',
        'email',
        'password',
        'pin',
        'voucher_code',
        'status',
        'order_id',
        'sold_at',
    ];

    protected $casts = [
        'sold_at' => 'datetime',
    ];

    /* ================= RELASI ================= */

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /* ================= SCOPES ================= */

    public function scopeAvailable($query)
    {
        return $query->where('status', 'available');
    }

    public function scopeForProduct($query, $productId)
    {
        return $query->where('product_id', $productId);
    }

    public function scopeSold($query)
    {
        return $query->where('status', 'sold');
    }
}
