<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentMethod extends Model
{
    use HasFactory;

    protected $fillable = [
        'images',
        'name',
        'code',
        'group',
        'type',
        'fee',
        'fee_percent',
        'minimum_amount',
        'maximum_amount',
        'provider',
        'status',
        'is_deposit',
        'account_name',
        'account_number',
        'manual_qris',
    ];

    protected $casts = [
        'status' => 'boolean',
        'is_deposit' => 'boolean',
    ];

    public static function publicList()
    {
        return static::where('status', true)
            ->select(
                'id',
                'images',
                'name',
                'code',
                'group',
                'type',
                'fee',
                'fee_percent',
                'minimum_amount',
                'maximum_amount',
                'provider',
                'status',
                'is_deposit',
                'account_name',
                'account_number',
                'manual_qris'
            )
            ->orderBy('group')
            ->get();
    }

    /**
     * List khusus deposit
     */
    public static function depositList()
    {
        return static::where('status', true)
            ->where('is_deposit', true)
            ->select(
                'id',
                'images',
                'name',
                'code',
                'group',
                'type',
                'fee',
                'fee_percent',
                'minimum_amount',
                'maximum_amount',
                'provider',
                'account_name',
                'account_number',
                'manual_qris'
            )
            ->orderBy('group')
            ->get();
    }
}
