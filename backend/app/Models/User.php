<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\LaravelPasskeys\Models\Concerns\HasPasskeys;
use Stephenjude\FilamentTwoFactorAuthentication\TwoFactorAuthenticatable;

class User extends Authenticatable implements FilamentUser, HasPasskeys
{
    use HasApiTokens, HasFactory, Notifiable;
    use TwoFactorAuthenticatable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'role',
        'phone_number',
        'saldo',
        'points',
        'password',
        'apikey',
        'status',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_confirmed_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() === 'admin') {
            return $this->role === 'admin';
        }

        if ($panel->getId() === 'reseller') {
            $allowed = \Outerweb\Settings\Models\Setting::where('key', 'reseller.allowed_roles')->value('value');
            $roles = $allowed ? array_map('trim', explode(',', $allowed)) : ['reseller', 'admin'];
            return in_array($this->role, $roles);
        }

        return false;
    }

    public function getWhatsappAttribute()
    {
        return $this->phone_number;
    }

    public function sessions()
    {
        return $this->hasMany(UserLogin::class);
    }

    public function activeSessions()
    {
        return $this->hasMany(UserLogin::class)
            ->where('expired_at', '>', now());
    }
}
