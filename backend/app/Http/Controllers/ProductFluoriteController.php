<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\Product;
use App\Models\Setting;
use App\Services\FluoriteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ProductFluoriteController extends Controller
{
    /**
     * Petakan app_name Fluorite ke brand game yang ada di toko.
     */
    private function resolveBrand(string $appName): string
    {
        $name = trim($appName);

        if (stripos($name, 'magic') !== false && Game::where('brand', 'FLUORITE-MAGIC')->exists()) {
            return 'FLUORITE-MAGIC';
        }

        if (stripos($name, 'fluorite') !== false && Game::where('brand', 'FLUORITE')->exists()) {
            return 'FLUORITE';
        }

        $fallback = strtoupper(preg_replace('/[^A-Za-z0-9]+/', '', $name) ?: 'OTHER');

        return Game::where('brand', $fallback)->exists() ? $fallback : $fallback;
    }

    public function fetchProduct(Request $request)
    {
        try {
            $settings = Setting::pluck('value', 'key');

            if (empty($settings['fluorite.api_key'] ?? null)) {
                return response()->json([
                    'status'  => false,
                    'message' => 'API Key Fluorite belum diatur di Settings.',
                ], 422);
            }

            $service      = app(FluoriteService::class);
            $applications = $service->getApplications();

            if (empty($applications)) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Gagal mengambil aplikasi Fluorite (cek API key).',
                ], 502);
            }

            $durations = collect(explode(',', (string) ($settings['fluorite.durations'] ?? '1,7,31')))
                ->map(fn ($d) => (int) trim($d))
                ->filter(fn ($d) => $d >= 1 && $d <= 31)
                ->unique()
                ->values()
                ->all();

            if (empty($durations)) {
                $durations = [1, 7, 31];
            }

            $creditPrice = (float) ($settings['fluorite.credit_price'] ?? 100);

            $creditCosts = [];
            foreach (explode(',', (string) ($settings['fluorite.duration_costs'] ?? '1:1,7:3,31:10')) as $pair) {
                $parts = array_map('trim', explode(':', $pair));
                if (count($parts) === 2 && (int) $parts[0] > 0) {
                    $creditCosts[(int) $parts[0]] = max(1, (int) $parts[1]);
                }
            }

            $profit        = (float) ($settings['fluorite.profit'] ?? 0);
            $profitGold    = (float) ($settings['fluorite.profit_gold'] ?? 0);
            $profitPlat    = (float) ($settings['fluorite.profit_platinum'] ?? 0);
            $profitReseller = (float) ($settings['fluorite.profit_reseller'] ?? 0);
            $profitSeller  = (float) ($settings['fluorite.profit_seller'] ?? 0);
            $profitGuest   = (float) ($settings['fluorite.profit_guest'] ?? 0);

            $created = 0;
            $updated = 0;
            $skipped = 0;

            foreach ($applications as $app) {
                $appId   = (int) ($app['id'] ?? 0);
                $appName = trim((string) ($app['app_name'] ?? ''));

                if ($appId <= 0 || $appName === '') {
                    $skipped++;
                    continue;
                }

                $brand = $this->resolveBrand($appName);
                $game  = Game::where('brand', $brand)->first();
                $category = $game?->category_id ?? 'Umum';

                foreach ($durations as $days) {
                    $code = 'FLT-' . $appId . '-' . $days;

                    $credits = $creditCosts[$days] ?? $days;
                    $price   = (int) ceil($creditPrice * $credits);

                    $sellDefault  = (int) ceil($price + ($price * $profit / 100));
                    $sellGold     = (int) ceil($price + ($price * $profitGold / 100));
                    $sellPlatinum = (int) ceil($price + ($price * $profitPlat / 100));
                    $sellReseller = (int) ceil($price + ($price * $profitReseller / 100));
                    $profitSellerEff = $profitSeller > 0 ? $profitSeller : $profitReseller;
                    $sellSeller   = (int) ceil($price + ($price * $profitSellerEff / 100));
                    $sellGuest    = (int) ceil($price + ($price * $profitGuest / 100));

                    $existing = Product::where('code', $code)->where('provider', 'fluorite')->first();

                    $payload = [
                        'title'                  => $appName . ' ' . $days . ' DAYS',
                        'brand'                  => $brand,
                        'category'               => $category,
                        'seller_price'           => $price,
                        'profit'                 => $profit,
                        'profit_gold'            => $profitGold,
                        'profit_platinum'        => $profitPlat,
                        'profit_reseller'        => $profitReseller,
                        'profit_guest'           => $profitGuest,
                        'profit_seller'          => $profitSeller,
                        'selling_price'          => $sellDefault,
                        'selling_price_gold'     => $sellGold,
                        'selling_price_platinum' => $sellPlatinum,
                        'selling_price_reseller' => $sellReseller,
                        'selling_price_seller'   => $sellSeller,
                        'selling_price_guest'    => $sellGuest,
                        'entitas_id'             => $appId . ':' . $days,
                    ];

                    if ($existing) {
                        if ($existing->locked_status) {
                            $skipped++;
                            continue;
                        }

                        $existing->update($payload);
                        $updated++;
                    } else {
                        Product::create($payload + [
                            'code'             => $code,
                            'type'             => 'Umum',
                            'type_transaction' => 'otomatis',
                            'provider'         => 'fluorite',
                            'status'           => 1,
                            'locked_status'    => 0,
                        ]);
                        $created++;
                    }
                }
            }

            return response()->json([
                'status'  => true,
                'message' => '✅ Sinkronisasi produk Fluorite selesai.',
                'created' => $created,
                'updated' => $updated,
                'skipped' => $skipped,
                'apps'    => count($applications),
            ]);
        } catch (\Throwable $e) {
            Log::error('Fluorite FetchProduct Error: ' . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Gagal sinkronisasi produk Fluorite.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
}