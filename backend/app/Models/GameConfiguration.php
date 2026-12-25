<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GameConfiguration extends Model
{
    use HasFactory;

    protected $table = 'game_configurations';

    protected $fillable = [
        'game_name',
        'required_inputs',
        'input_fields',
        'options',
        'guide_text',
        'guide_image',
        'code_validation_nickname',
        'status_validation_nickname',
    ];

    protected $casts = [
        'required_inputs' => 'array',
        'input_fields'    => 'array',
        'options'         => 'array',
        'guide_image'     => 'array',
        'status_validation_nickname' => 'string',
    ];
}
