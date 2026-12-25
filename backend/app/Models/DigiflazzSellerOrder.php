<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DigiflazzSellerOrder extends Model
{
    protected $fillable = [
        'order_id', 
        'provider', 
        'ref_id', 
        'product', 
        'code_product', 
        'type', 
        'target',
        'zone', 
        'buy_status', 
        'price', 
        'profit', 
        'note', 
        'reference_number', 
        'df_message', 
        'seller_price', 
        'serial_number', 
        'username'
    ];
}
