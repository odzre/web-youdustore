<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VoucherLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'voucher_id',
        'user_id',
        'order_id',      // 🔑 biar tahu dipakai di order mana
        'discount',      // 🔑 berapa diskon yang diberikan
        'ip',
        'device',
        'id_games',      // 🔑 ID akun game yang dipakai
        'server_games',  // 🔑 Server game
    ];

    public function voucher()
    {
        return $this->belongsTo(Voucher::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
