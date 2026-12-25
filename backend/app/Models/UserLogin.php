<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserLogin extends Model
{
    use HasFactory;

    protected $table = 'user_logins';

    public $timestamps = true;

    protected $fillable = [
        'user_id',
        'device_id',          // ✅ tambah
        'ip_address',
        'user_agent',
        'country',
        'city',
        'region',             // ✅ tambah
        'isp',
        'device',
        'browser',
        'os',
        'is_current_device',  // ✅ tambah
        'last_active',
        'expired_at',         // ✅ tambah
    ];

    protected $casts = [
        'last_active' => 'datetime',
        'expired_at'  => 'datetime',
        'created_at'  => 'datetime',
        'updated_at'  => 'datetime',
        'is_current_device' => 'boolean',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELATION
    |--------------------------------------------------------------------------
    */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /*
    |--------------------------------------------------------------------------
    | HELPER (OPSIONAL TAPI BAGUS)
    |--------------------------------------------------------------------------
    */

    // cek apakah session masih aktif
    public function isActive()
    {
        return $this->expired_at === null || $this->expired_at->isFuture();
    }

    public function activeSessions()
    {
        return $this->hasMany(UserLogin::class)
            ->where('expired_at', '>', now());
    }
}
