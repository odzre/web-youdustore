<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\Product;
use App\Models\Profit;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ProductNvdstoreController extends Controller
{
    public function fetchProduct(Request $request)
    {
        $settings   = Setting::all()->pluck('value', 'key')->toArray();
        $updateOnly = $request->boolean('update_only', false);
        $sandbox    = $request->boolean('sandbox', false);

        $filterBrands = $request->input('brands', []);
        if (!is_array($filterBrands)) {
            $filterBrands = explode(',', $filterBrands);
        }

        $baseUrl   = $settings['nvdstore.base_url'] ?? 'https://api.nvdstore.com/api/v2';
        $userKey   = $settings['nvdstore.user_api_key'] ?? null;
        $globalKey = $settings['nvdstore.global_api_key'] ?? null;

        if (!$userKey || !$globalKey) {
            return response()->json([
                'status'  => false,
                'message' => 'API Key NVDSTORE belum diatur.',
            ], 422);
        }

        try {

            $response = Http::withOptions(['force_ip_resolve' => 'v4'])
                ->withHeaders([
                    'Authorization' => "Bearer {$userKey}",
                    'X-API-KEY'     => $globalKey,
                    'Accept'        => 'application/json',
                ])
                ->get($baseUrl . '/product', [
                    'mode' => $sandbox ? 'sandbox' : null,
                ]);

            $json = $response->json();

            if (!$response->successful() || !isset($json['data']) || !is_array($json['data'])) {
                Log::error('NVDSTORE invalid response: ' . $response->body());
                return response()->json([
                    'status'  => false,
                    'message' => $json['message'] ?? 'Gagal mengambil data dari NVDSTORE.',
                ], 400);
            }

            $products = $json['data'];
            $count = 0;

            foreach ($products as $item) {

                $code   = $item['code'] ?? null;
                $title  = $item['serviceName'] ?? null;
                $brand  = $item['category'] ?? 'Umum';
                $price  = (float)($item['price'] ?? 0);
                $status = ($item['status'] ?? 'inactive') === 'active' ? 1 : 0;

                if (!empty($filterBrands) && !in_array($brand, $filterBrands)) {
                    continue;
                }

                if (!$code || !$title || !$price) continue;

                $game         = Game::where('brand', $brand)->first();
                $profitRecord = $game ? Profit::where('game_id', $game->id)->first() : null;

                $profit         = ($price * ($profitRecord?->profit_percentage ?? $settings['nvdstore.profit'] ?? 0)) / 100;
                $profitGold     = ($price * ($profitRecord?->profit_gold_percentage ?? $settings['nvdstore.profit_gold'] ?? 0)) / 100;
                $profitPlatinum = ($price * ($profitRecord?->profit_platinum_percentage ?? $settings['nvdstore.profit_platinum'] ?? 0)) / 100;
                $profitReseller = ($price * ($profitRecord?->profit_reseller_percentage ?? $settings['nvdstore.profit_reseller'] ?? 0)) / 100;
                $profitGuest    = ($price * ($profitRecord?->profit_guest_percentage ?? $settings['nvdstore.profit_guest'] ?? 0)) / 100;

                $sellingPrice         = ceil($price + $profit);
                $sellingPriceGold     = ceil($price + $profitGold);
                $sellingPricePlatinum = ceil($price + $profitPlatinum);
                $sellingPriceReseller = ceil($price + $profitReseller);
                $sellingPriceGuest    = ceil($price + $profitGuest);

                $existing = Product::where('code', $code)
                    ->where('provider', 'nvdstore')
                    ->first();

                if ($existing) {

                    if ($updateOnly) {
                        $existing->update([
                            'seller_price'           => $price,
                            'profit'                 => $profit,
                            'profit_gold'            => $profitGold,
                            'profit_platinum'        => $profitPlatinum,
                            'profit_reseller'        => $profitReseller,
                            'profit_guest'           => $profitGuest,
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
                            'profit'                  => $profit,
                            'profit_gold'             => $profitGold,
                            'profit_platinum'         => $profitPlatinum,
                            'profit_reseller'         => $profitReseller,
                            'profit_guest'            => $profitGuest,
                            'selling_price'           => $sellingPrice,
                            'selling_price_gold'      => $sellingPriceGold,
                            'selling_price_platinum'  => $sellingPricePlatinum,
                            'selling_price_reseller'  => $sellingPriceReseller,
                            'selling_price_guest'     => $sellingPriceGuest,
                            'description'             => null,
                            'type_transaction'        => 'otomatis',
                            'provider'                => 'nvdstore',
                            'status'                  => $status,
                            'locked_status'           => 0,
                        ]);
                    }
                }

                $count++;
            }

            return response()->json([
                'status'  => true,
                'message' => "Berhasil sinkronisasi {$count} produk dari NVDSTORE.",
            ]);
        } catch (\Throwable $e) {

            Log::error('NVDSTORE Sync Error: ' . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Gagal sinkronisasi produk dari NVDSTORE.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function getAvailableBrands()
    {
        $settings = Setting::all()->pluck('value', 'key')->toArray();

        $baseUrl   = $settings['nvdstore.base_url'] ?? 'https://api.nvdstore.com/api/v2';
        $userKey   = $settings['nvdstore.user_api_key'] ?? null;
        $globalKey = $settings['nvdstore.global_api_key'] ?? null;

        if (!$userKey || !$globalKey) {
            return response()->json([
                'status'  => false,
                'message' => 'API Key NVDSTORE belum diatur.',
            ], 422);
        }

        try {

            $response = Http::withOptions(['force_ip_resolve' => 'v4'])
                ->withHeaders([
                    'Authorization' => "Bearer {$userKey}",
                    'X-API-KEY'     => $globalKey,
                    'Accept'        => 'application/json',
                ])
                ->get($baseUrl . '/product');

            if (!$response->successful()) {
                Log::error('NVDSTORE Brand Error: ' . $response->body());

                return response()->json([
                    'status'  => false,
                    'message' => 'Gagal mengambil data brand NVDSTORE.',
                ], 400);
            }

            $data = $response->json();

            $brands = collect($data['data'] ?? [])
                ->pluck('category')
                ->filter(fn($b) => filled($b))
                ->unique()
                ->sort()
                ->values()
                ->toArray();

            return response()->json([
                'status' => true,
                'brands' => $brands,
            ]);
        } catch (\Throwable $e) {

            Log::error('NVDSTORE getAvailableBrands Error: ' . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Gagal mengambil daftar brand dari NVDSTORE.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
}
