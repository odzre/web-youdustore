<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SaldoLog extends Model
{
    use HasFactory;
    
    
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }


    protected $fillable = [
        'user_id',
        'type',
        'amount',
        'amount_before',
        'amount_after',
        'description',
        'order_id',
    ];
}
