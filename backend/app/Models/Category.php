<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'sort',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean', // 🟢 otomatis ubah 1/0 jadi true/false
    ];

    public function games()
    {
        return $this->hasMany(Game::class);
    }
}
