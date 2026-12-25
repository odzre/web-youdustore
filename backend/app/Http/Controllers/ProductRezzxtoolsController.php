<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\Product;
use App\Models\Profit;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ProductRezzxtoolsController extends Controller
{
    /**
     * Sinkronisasi plan RezzxTools → produk.
     * GET /me mengembalikan daftar plan (id, label_en, unit_cents).
     */
    public function fetchProduct(Request $request)
    {
        $mode = $request->input('mode') === 'create' ? 'create' : 'update';

        try {
            $settings = Setting::pluck('value', 'key');

            $apiKey       = $settings['rezzxtools.api_key'] ?? null;
            $baseUrl      = rtrim($settings['rezzxtools.base_url'] ?? 'https://api.rezzxtools.com/api/x', '/');
            $exchangeRate = (float) ($settings['rezzxtools.exchange_rate'] ?? 16200);

            if (empty($apiKey)) {
                return response()->json([
                    'status'  => false,
                    'message' => 'API Key RezzxTools belum diatur di Settings.',
                ], 422);
            }

            $response = \Illuminate\Support\Facades\Http::withToken($apiKey)
                ->acceptJson()
                ->timeout(30)
                ->get($baseUrl . '/me');

            $json = $response->json() ?? [];

            if (($json['ok'] ?? false) !== true) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Gagal mengambil data akun RezzxTools: ' . ($json['error'] ?? 'unknown'),
                ], 502);
            }

            $plans = $json['plans'] ?? [];

            if (empty($plans)) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Tidak ada plan yang tersedia pada akun RezzxTools.',
                ], 422);
            }

            $game   = Game::where('brand', 'REZZXTOOLS')->first();
            $brand  = $game?->brand ?? 'REZZXTOOLS';
            $category = $game?->category_id;

            $profit         = (float) ($settings['rezzxtools.profit'] ?? 0);
            $profitGold     = (float) ($settings['rezzxtools.profit_gold'] ?? 0);
            $profitPlatinum = (float) ($settings['rezzxtools.profit_platinum'] ?? 0);
            $profitReseller = (float) ($settings['rezzxtools.profit_reseller'] ?? 0);
            $profitGuest    = (float) ($settings['rezzxtools.profit_guest'] ?? 0);

            $countCreated = 0;
            $countUpdated = 0;
            $countSkipped = 0;

            foreach ($plans as $plan) {
                if (!($plan['enabled'] ?? true)) {
                    $countSkipped++;
                    continue;
                }

                $planId    = (int) ($plan['id'] ?? 0);
                $label     = trim((string) ($plan['label_en'] ?? ('Plan ' . $planId)));
                $unitCents = (int) ($plan['unit_cents'] ?? ($plan['base_cents'] ?? 0));

                if ($planId <= 0 || $unitCents <= 0) {
                    $countSkipped++;
                    continue;
                }

                $code = 'REZZX-' . $planId;

                // Modal IDR dari USD cents: (unit_cents / 100) × kurs
                $price = (int) ceil(($unitCents / 100) * $exchangeRate);

                $sellDefault  = (int) ceil($price + ($price * $profit / 100));
                $sellGold     = (int) ceil($price + ($price * $profitGold / 100));
                $sellPlatinum = (int) ceil($price + ($price * $profitPlatinum / 100));
                $sellReseller = (int) ceil($price + ($price * $profitReseller / 100));
                $sellGuest    = (int) ceil($price + ($price * $profitGuest / 100));

                $existing = Product::where('code', $code)
                    ->where('provider', 'rezzxtools')
                    ->first();

                if ($existing) {
                    // Skip jika dikunci (harga/status diatur manual oleh admin)
                    if ($existing->locked_status) {
                        $countSkipped++;
                        continue;
                    }

                    $existing->update([
                        'title'                  => $label,
                        'seller_price'           => $price,
                        'profit'                 => $profit,
                        'profit_gold'            => $profitGold,
                        'profit_platinum'        => $profitPlatinum,
                        'profit_reseller'        => $profitReseller,
                        'profit_guest'           => $profitGuest,
                        'selling_price'          => $sellDefault,
                        'selling_price_gold'     => $sellGold,
                        'selling_price_platinum' => $sellPlatinum,
                        'selling_price_reseller' => $sellReseller,
                        'selling_price_guest'    => $sellGuest,
                        'entitas_id'             => (string) $planId,
                    ]);
                    $countUpdated++;
                } else {
                    Product::create([
                        'code'                   => $code,
                        'title'                  => $label,
                        'brand'                  => $brand,
                        'type'                   => 'Umum',
                        'category'               => $category,
                        'seller_price'           => $price,
                        'profit'                 => $profit,
                        'profit_gold'            => $profitGold,
                        'profit_platinum'        => $profitPlatinum,
                        'profit_reseller'        => $profitReseller,
                        'profit_guest'           => $profitGuest,
                        'selling_price'          => $sellDefault,
                        'selling_price_gold'     => $sellGold,
                        'selling_price_platinum' => $sellPlatinum,
                        'selling_price_reseller' => $sellReseller,
                        'selling_price_guest'    => $sellGuest,
                        'description'            => 'RezzxTools — ' . $label,
                        'type_transaction'       => 'otomatis',
                        'provider'               => 'rezzxtools',
                        'entitas_id'             => (string) $planId,
                        'status'                 => 1,
                        'locked_status'          => 0,
                    ]);
                    $countCreated++;
                }
            }

            return response()->json([
                'status'  => true,
                'message' => '✅ Sinkronisasi produk RezzxTools selesai.',
                'created' => $countCreated,
                'updated' => $countUpdated,
                'skipped' => $countSkipped,
            ]);
        } catch (\Throwable $e) {
            Log::error('RezzxTools FetchProduct Error: ' . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Gagal sinkronisasi produk RezzxTools.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
}
