<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ClientInfoMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        // skip route tertentu (optional)
        if ($request->is('api/*/callback')) {
            return $next($request);
        }

        try {
            // 🔥 1. Ambil IP terbaik (prioritas IPv4)
            $ip = $request->header('CF-Connecting-IP')
                ?? ($request->header('X-Forwarded-For')
                    ? explode(',', $request->header('X-Forwarded-For'))[0]
                    : null)
                ?? $request->ip();

            // 🔥 jika IPv6 → coba fallback IPv4
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
                $fallback = explode(',', $request->header('X-Forwarded-For') ?? '')[0];

                if (filter_var($fallback, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                    $ip = $fallback;
                }
            }

            $userAgent = $request->userAgent() ?? 'Unknown';

            // default
            $location = [
                'country' => 'Unknown',
                'region'  => 'Unknown',
                'city'    => 'Unknown',
                'isp'     => 'Unknown',
                'asn'     => null,
            ];

            // 🔥 2. langsung pakai ip-api (hapus geoip biar konsisten)
            try {
                $response = Http::timeout(4)
                    ->get("http://ip-api.com/json/{$ip}?fields=status,country,regionName,city,isp,org,as,asname,query");

                if ($response->ok() && $response->json('status') === 'success') {
                    $location = [
                        'country' => $response->json('country') ?? 'Unknown',
                        'region'  => $response->json('regionName') ?? 'Unknown',
                        'city'    => $response->json('city') ?? 'Unknown',
                        'isp'     => $response->json('isp') ?? 'Unknown',
                        'asn'     => $response->json('as') ?? null,
                    ];
                }
            } catch (\Throwable $e) {
                // silent fail
            }

            // 🔥 3. inject ke request (INI YANG DIPAKAI CONTROLLER)
            $request->merge([
                'client_info' => [
                    'ip'         => $ip,
                    'country'    => $location['country'],
                    'region'     => $location['region'],
                    'city'       => $location['city'],
                    'isp'        => $location['isp'],
                    'asn'        => $location['asn'],
                    'user_agent' => $userAgent,
                ],
            ]);
        } catch (\Throwable $e) {
            // jangan ganggu request utama
        }

        return $next($request);
    }
}
