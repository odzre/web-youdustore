<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\Product;
use App\Models\Profit;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ProductBostGameController extends Controller
{
    public function fetchProduct(Request $request)
    {
        $settings   = Setting::all()->pluck('value', 'key')->toArray();
        $updateOnly = $request->boolean('update_only', false);
        $filterBrands = $request->input('brands', []);

        if (!is_array($filterBrands)) {
            $filterBrands = explode(',', $filterBrands);
        }

        $apiKey = $settings['bostgame.api_key'] ?? null;

        if (!$apiKey) {
            return response()->json([
                'status'  => false,
                'message' => 'API Key BostGame belum diatur.',
            ], 422);
        }

        try {
            $endpoint = 'https://api.bostgame.com/v1/products';
            $response = Http::withOptions(['force_ip_resolve' => 'v4'])
                ->withHeaders([
                    'Authorization' => $apiKey,
                    'Accept'        => 'application/json',
                ])
                ->get($endpoint);

            $json = $response->json();

            if (!$response->successful() || !isset($json['data']) || !is_array($json['data'])) {
                Log::error('BOSTGAME invalid response: ' . $response->body());
                return response()->json([
                    'status'  => false,
                    'message' => $json['message'] ?? 'Gagal mengambil data dari BOSTGAME.',
                ], 400);
            }

            $products = $json['data'];
            $count = 0;

            foreach ($products as $item) {
                $code  = $item['product_code'] ?? null;
                $title = $item['product_name'] ?? null;
                $brand = $item['category_title'] ?? 'Umum';
                $price = (float)($item['product_price'] ?? 0);
                $status = $item['is_active'] ? 1 : 0;

                if (!empty($filterBrands) && !in_array($brand, $filterBrands)) {
                    continue;
                }

                if (!$code || !$title || !$price) continue;

                $game = Game::where('brand', $brand)->first();
                $profitRecord = $game ? Profit::where('game_id', $game->id)->first() : null;

                $profitPersen      = (float)($profitRecord?->profit_percentage ?? $settings['bostgame.profit'] ?? 0);
                $profitGoldPersen  = (float)($profitRecord?->profit_gold_percentage ?? $settings['bostgame.profit_gold'] ?? 0);
                $profitPlatPersen  = (float)($profitRecord?->profit_platinum_percentage ?? $settings['bostgame.profit_platinum'] ?? 0);
                $profitResellerPersen = (float)($profitRecord?->profit_reseller_percentage ?? $settings['bostgame.profit_reseller'] ?? 0);
                $profitGuestPersen = (float)($profitRecord?->profit_guest_percentage ?? $settings['bostgame.profit_guest'] ?? 0);

                $sellingPrice         = ceil($price + ($price * $profitPersen / 100));
                $sellingPriceGold     = ceil($price + ($price * $profitGoldPersen / 100));
                $sellingPricePlatinum = ceil($price + ($price * $profitPlatPersen / 100));
                $sellingPriceReseller = ceil($price + ($price * $profitResellerPersen / 100));
                $sellingPriceGuest    = ceil($price + ($price * $profitGuestPersen / 100));

                $existing = Product::where('code', $code)
                    ->where('provider', 'bostgame')
                    ->first();

                if ($existing) {
                    if ($updateOnly) {
                        $existing->update([
                            'seller_price'           => $price,
                            'profit'                 => $profitPersen,
                            'profit_gold'            => $profitGoldPersen,
                            'profit_platinum'        => $profitPlatPersen,
                            'profit_reseller'        => $profitResellerPersen,
                            'profit_guest'           => $profitGuestPersen,
                            'selling_price'          => $sellingPrice,
                            'selling_price_gold'     => $sellingPriceGold,
                            'selling_price_platinum' => $sellingPricePlatinum,
                            'selling_price_reseller' => $sellingPriceReseller,
                            'selling_price_guest'    => $sellingPriceGuest,
                            'status'                 => (($status == 1) ? $existing->status : 0),
                        ]);
                    }
                } else {
                    if (!$updateOnly) {
                        Product::create([
                            'code'                    => $code,
                            'title'                   => $title,
                            'brand'                   => $brand,
                            'type'                    => 'Umum',
                            'category'                => 'Top Up',
                            'seller_price'            => $price,
                            'profit'                  => $profitPersen,
                            'profit_gold'             => $profitGoldPersen,
                            'profit_platinum'         => $profitPlatPersen,
                            'profit_reseller'         => $profitResellerPersen,
                            'profit_guest'            => $profitGuestPersen,
                            'selling_price'           => $sellingPrice,
                            'selling_price_gold'      => $sellingPriceGold,
                            'selling_price_platinum'  => $sellingPricePlatinum,
                            'selling_price_reseller'  => $sellingPriceReseller,
                            'selling_price_guest'     => $sellingPriceGuest,
                            'description'             => null,
                            'type_transaction'        => 'otomatis',
                            'provider'                => 'bostgame',
                            'status'                  => $status,
                            'locked_status'           => 0,
                        ]);
                    }
                }

                $count++;
            }

            return response()->json([
                'status'  => true,
                'message' => "Berhasil sinkronisasi {$count} produk dari BostGame.",
            ]);
        } catch (\Throwable $e) {
            Log::error('BostGame Sync Error: ' . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Gagal sinkronisasi produk dari BostGame.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function getAvailableBrands()
    {
        $settings = Setting::all()->pluck('value', 'key')->toArray();
        $apiKey = $settings['bostgame.api_key'] ?? null;

        if (!$apiKey) {
            return response()->json([
                'status'  => false,
                'message' => 'API Key BostGame belum diatur.',
            ], 422);
        }

        try {
            $response = Http::withOptions(['force_ip_resolve' => 'v4'])
                ->withHeaders([
                    'Authorization' => $apiKey,
                    'Accept'        => 'application/json',
                ])
                ->get('https://api.bostgame.com/v1/category');

            $brands = collect($response->json()['data'] ?? [])
                ->pluck('category_title')
                ->filter(fn($b) => filled($b))
                ->unique()
                ->sort()
                ->values();

            return response()->json([
                'status' => true,
                'brands' => $brands,
            ]);
        } catch (\Throwable $e) {
            Log::error('BostGame getAvailableBrands Error: ' . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Gagal mengambil daftar brand dari BostGame.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
}
