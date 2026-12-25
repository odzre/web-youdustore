<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use App\Models\User;

class JwtVoucherMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (!$token) {
            Log::info('JWT Voucher: Guest access');
            return $next($request);
        }

        try {
            $decoded = JWT::decode(
                $token,
                new Key(config('nextauth.secret'), 'HS256')
            );

            $payload = (array) $decoded;

            Log::info('JWT Voucher Middleware: Token decoded', $payload);

            $user = User::where('email', $payload['email'] ?? null)->first();

            if (!$user) {
                Log::warning('JWT Voucher: user tidak ditemukan');
                return $next($request);
            }

            // login user
            Auth::loginUsingId($user->id);

            /**
             * ✅ SIMPAN KE REQUEST ATTRIBUTES
             * BUKAN merge()
             */
            $request->attributes->set('auth_user', (object)[
                'id'    => $user->id,
                'email' => $user->email,
                'role'  => $user->role,
            ]);
        } catch (\Throwable $e) {
            Log::warning('JWT Voucher Middleware: Token tidak valid', [
                'error' => $e->getMessage(),
            ]);
        }

        return $next($request);
    }
}
