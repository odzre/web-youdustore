<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use App\Models\User;
use App\Models\UserLogin;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class JwtMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();

        if (!$token) {
            // Log::info('JWT Middleware: Tidak ada bearer token, lanjut ke next middleware.');
            return $next($request);
        }

        try {
            // 🔥 decode JWT
            $decoded = JWT::decode($token, new Key(config('nextauth.secret'), 'HS256'));
            $decodedArray = (array) $decoded;

            if (!isset($decodedArray['email'])) {
                return response()->json([
                    'message' => 'Unauthorized: Invalid token structure'
                ], Response::HTTP_UNAUTHORIZED);
            }

            // 🔥 ambil user
            $user = User::where('email', $decodedArray['email'])->first();

            if (!$user) {
                return response()->json([
                    'message' => 'User not found'
                ], Response::HTTP_NOT_FOUND);
            }

            // 🔥 set auth user
            $request->setUserResolver(function () use ($user) {
                return $user;
            });

            Auth::loginUsingId($user->id);

            // ============================
            // 🔥 DEVICE VALIDATION (WAJIB)
            // ============================

            $deviceId = $request->header('x-device-id');
            if (!$deviceId) {
                return response()->json([
                    'message' => 'Unauthorized: Device ID missing'
                ], 401);
            }

            $session = UserLogin::where('user_id', $user->id)
                ->where('device_id', $deviceId)
                ->first();

            if (!$session) {
                return response()->json([
                    'message' => 'Session expired (device removed)'
                ], 401);
            }

            // ============================

        } catch (\Exception $e) {
            Log::error('💥 JWT ERROR', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'message' => 'Unauthorized: Invalid or expired token',
            ], Response::HTTP_UNAUTHORIZED);
        }

        return $next($request);
    }
}
