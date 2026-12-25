<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use App\Observers\DepositObserver;

#[ObservedBy([DepositObserver::class])]
class Deposit extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'payment_method_id',
        'invoice_number',
        'payment_name',
        'payment_method',
        'payment_code',
        'amount',
        'fee',
        'total_amount',
        'payment_status',
        'payment_instructions',
        'status_desc',
        'expired_at',
        'paid_at',
    ];

    protected $casts = [
        'payment_instructions' => 'array',
        'expired_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }
}
