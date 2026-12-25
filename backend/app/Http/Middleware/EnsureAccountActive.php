<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blokir user yang tidak aktif (Banned/Suspended/Inactive) dari transaksi.
 * Saldo tidak dapat dipakai dan order/deposit ditolak.
 */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user() ?? Auth::user();

        if ($user && strcasecmp((string) $user->status, 'Active') !== 0) {
            return response()->json([
                'success'        => false,
                'code'           => 'ACCOUNT_SUSPENDED',
                'account_status' => $user->status,
                'message'        => 'Akun Anda sedang disuspend. Saldo dan transaksi tidak dapat digunakan. Hubungi admin.',
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}