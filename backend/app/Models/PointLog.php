<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PointLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',
        'amount',
        'points_before',
        'points_after',
        'description',
        'order_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
