<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ClientInfoController extends Controller
{
    public function index(Request $request)
    {
        // 🔹 Ambil IP asli dari berbagai kemungkinan header
        $ip = $request->header('CF-Connecting-IP')
            ?? ($request->header('X-Forwarded-For')
                ? explode(',', $request->header('X-Forwarded-For'))[0]
                : null)
            ?? $request->ip();

        $userAgent = $request->userAgent();

        $location = [
            'country' => 'Unknown',
            'region'  => 'Unknown',
            'city'    => 'Unknown',
        ];

        // 🔹 Gunakan geoip() jika tersedia
        try {
            if (function_exists('geoip')) {
                $geo = geoip($ip);
                if ($geo && !empty($geo->country)) {
                    $location = [
                        'country' => $geo->country ?? 'Unknown',
                        'region'  => $geo->state_name ?? 'Unknown',
                        'city'    => $geo->city ?? 'Unknown',
                    ];
                }
            }
        } catch (\Throwable $e) {
        }


        if ($location['country'] === 'Unknown') {
            try {
                $geoConfig = config('geoip.drivers.ip-api');
                $url = rtrim($geoConfig['url'], '/') . '/' . $ip . '?fields=status,country,regionName,city,isp,as,asname';
                $response = Http::timeout(5)->get($url);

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
                // fallback gagal, biarkan Unknown
            }
        }

        // 🔹 Data akhir
        $clientInfo = [
            'ip'          => $ip,
            'user_agent'  => $userAgent,
            'country'     => $location['country'],
            'region'      => $location['region'],
            'city'        => $location['city'],
            'isp'         => $location['isp'],
            'asn'         => $location['asn'],



        ];

        return response()->json([
            'success' => true,
            'data'    => $clientInfo,
        ]);
    }
}
