<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Voucher extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'type',
        'amount',
        'max_discount',
        'min_amount',
        'usage_limit',
        'used',
        'max_daily_usage',
        'max_usage_per_id',
        'max_usage_per_ip',
        'max_usage_per_device',
        'note',
        'expires_at',
        'is_active',
        'game_id',
        'allowed_roles',
        'is_public',
    ];

    protected $casts = [
        'expires_at'    => 'datetime',
        'allowed_roles' => 'array',
    ];

    public function game()
    {
        return $this->belongsTo(Game::class);
    }

    public function incrementUsage()
    {
        $this->increment('used');
    }

    public function logs()
    {
        return $this->hasMany(VoucherLog::class);
    }

    public function clientAvailable()
    {
        return $this->is_active && $this->is_public;
    }

    // Scope untuk query list voucher frontend
    public function scopeClientAvailable($query)
    {
        return $query->where('is_active', true)
            ->where('is_public', true);
    }
}
