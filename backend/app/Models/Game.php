<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Game extends Model
{
    use HasFactory;

    protected $fillable = [
        'image',
        'banner',
        'logo',
        'character',
        'title',
        'developers',
        'brand',
        'vendors',
        'brands',
        'types',
        'category_id',
        'slug',
        'description',
        'status',
        'populer',
        'sort',
        'allow_multi_quantity',
    ];

    protected $hidden = [
        'vendors',
        'brands',
        'types',
    ];

    protected $casts = [
        'allow_multi_quantity' => 'boolean',
        'vendors' => 'array',
        'brands'  => 'array',
        'types'   => 'array',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($game) {
            if (empty($game->slug)) {
                $game->slug = Str::slug($game->title);
            }
        });
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function profit()
    {
        return $this->hasOne(Profit::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function gameConfiguration()
    {
        return $this->hasOne(GameConfiguration::class, 'game_name', 'title');
    }
}
