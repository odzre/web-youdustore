<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use App\Observers\OrderObserver;

#[ObservedBy([OrderObserver::class])]
class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'ref_id',
        'user_id',
        'games',
        'product',
        'type',
        'code_product',
        'id_games',
        'server_games',
        'order_inputs',
        'quantity',
        'nickname',
        'email',
        'whatsapp',
        'voucher_id',
        'code_voucher',
        'discount_voucher',
        'price',
        'discount_price',
        'profit',
        'fee',
        'total_price',
        'payment_name',
        'payment_method',
        'payment_code',
        'expired_time',
        'payment_status',
        'buy_status',
        'payment_instructions',
        'serial_number',
        'df_message',
        'provider',
        'source',
        'is_sandbox',
        'callback_url',
    ];

    protected $casts = [
        'price' => 'integer',
        'discount_price' => 'integer',
        'discount_voucher' => 'integer',
        'profit' => 'integer',
        'total_price' => 'integer',
        'payment_instructions' => 'array',
        'order_inputs' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function voucher()
    {
        return $this->belongsTo(Voucher::class, 'voucher_id');
    }
}
