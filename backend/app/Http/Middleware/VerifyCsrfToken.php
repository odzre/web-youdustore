<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    protected $except = [
        'yigames/callback',
        'excellstore/callback',
        'api/excellstore/callback',
        'tokovoucher/*',
        'api/odzre/callback',
    ];
}
