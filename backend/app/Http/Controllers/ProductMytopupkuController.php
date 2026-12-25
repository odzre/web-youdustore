<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\Product;
use App\Models\Profit;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ProductMytopupkuController extends Controller
{
    /**
     * 📦 Sinkronisasi produk dari MYTOPUPKU API
     */
    public function fetchProduct(Request $request)
    {
        $settings   = Setting::all()->pluck('value', 'key')->toArray();
        $updateOnly = $request->boolean('update_only', false);

        $filterBrands = $request->input('brands', []);
        if (!is_array($filterBrands)) {
            $filterBrands = explode(',', $filterBrands);
        }

        $apiKey  = $settings['mytopupku.api_key'] ?? null;
        $xApiKey = $settings['mytopupku.x_api_key'] ?? null;

        if (!$apiKey || !$xApiKey) {
            return response()->json([
                'status'  => false,
                'message' => 'API Key MYTOPUPKU belum diatur.',
            ], 422);
        }

        try {
            $response = Http::withHeaders([
                'X-API-KEY'    => $xApiKey,
                'Content-Type' => 'application/json',
                'Accept'       => 'application/json',
            ])->post('https://api.mytopupku.com/api/v2/product', [
                'api_key'  => $apiKey,
                'currency' => 'IDR',
            ]);

            $json = $response->json();

            Log::info('📦 [MYTOPUPKU SYNC] API Response', [
                'http_status' => $response->status(),
                'status'      => $json['status'] ?? null,
                'message'     => $json['message'] ?? null,
                'data_count'  => is_array($json['data'] ?? null) ? count($json['data']) : 'not_array',
                'data_keys'   => is_array($json['data'] ?? null) && count($json['data']) > 0
                    ? array_keys($json['data'][0] ?? $json['data'])
                    : [],
                'sample_item' => is_array($json['data'] ?? null) && count($json['data']) > 0
                    ? ($json['data'][0] ?? 'empty')
                    : 'no_data',
            ]);

            if (!($json['status'] ?? false)) {
                return response()->json([
                    'status'  => false,
                    'message' => $json['message'] ?? 'Gagal mengambil data dari MYTOPUPKU API',
                    'raw_response' => $json,
                ], 400);
            }

            $products = $json['data'] ?? [];
            $synced   = 0;
            $created  = 0;
            $skipped  = 0;

            foreach ($products as $item) {
                $code     = $item['code'] ?? null;
                $title    = $item['serviceName'] ?? ($item['name'] ?? ($item['product_name'] ?? null));
                $brand    = $item['category'] ?? ($item['brand'] ?? ($item['game'] ?? null));
                $price    = (float)($item['price'] ?? ($item['sell_price'] ?? 0));
                $status   = ($item['status'] ?? '') === 'available' || ($item['status'] ?? '') === 'active' ? 1 : 0;

                // Filter brand jika ada
                if (!empty($filterBrands) && !in_array($brand, $filterBrands)) {
                    continue;
                }

                if (!$code || !$title || !$brand || !$price) {
                    $skipped++;
                    Log::debug('⏭️ [MYTOPUPKU SYNC] Skipped product', [
                        'code' => $code, 'title' => $title, 'brand' => $brand, 'price' => $price,
                        'raw_item' => $item,
                    ]);
                    continue;
                }

                // Cari profit dari game atau setting global
                $game         = Game::where('brand', $brand)->first();
                $profitRecord = $game ? Profit::where('game_id', $game->id)->first() : null;

                $profit          = ($price * ($profitRecord?->profit_percentage ?? $settings['mytopupku.profit'] ?? 0)) / 100;
                $profitGold      = ($price * ($profitRecord?->profit_gold_percentage ?? $settings['mytopupku.profit_gold'] ?? 0)) / 100;
                $profitPlatinum  = ($price * ($profitRecord?->profit_platinum_percentage ?? $settings['mytopupku.profit_platinum'] ?? 0)) / 100;
                $profitReseller  = ($price * ($profitRecord?->profit_reseller_percentage ?? $settings['mytopupku.profit_reseller'] ?? 0)) / 100;
                $profitGuest     = ($price * ($profitRecord?->profit_guest_percentage ?? $settings['mytopupku.profit_guest'] ?? 0)) / 100;

                $sellingPrice         = ceil($price + $profit);
                $sellingPriceGold     = ceil($price + $profitGold);
                $sellingPricePlatinum = ceil($price + $profitPlatinum);
                $sellingPriceReseller = ceil($price + $profitReseller);
                $sellingPriceGuest    = ceil($price + $profitGuest);

                $existingProduct = Product::where('code', $code)
                    ->where('provider', 'mytopupku')
                    ->first();

                // Cek apakah code sudah dipakai provider lain
                $codeUsedByOther = !$existingProduct
                    ? Product::where('code', $code)->where('provider', '!=', 'mytopupku')->exists()
                    : false;

                if ($existingProduct) {
                    if ($updateOnly) {
                        // Skip jika dikunci
                        if ($existingProduct->locked_status) {
                            $skipped++;
                            continue;
                        }

                        $existingProduct->update([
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
                            'status'                 => (($status == 1) ? $existingProduct->status : 0),
                        ]);
                        $synced++;
                    }
                } elseif ($codeUsedByOther) {
                    // Code sudah dipakai provider lain, skip
                    $skipped++;
                    Log::debug("⏭️ [MYTOPUPKU SYNC] Code '{$code}' sudah dipakai provider lain, skip.");
                } else {
                    if (!$updateOnly) {
                        try {
                            Product::create([
                                'code'                    => $code,
                                'title'                   => $title,
                                'brand'                   => $brand,
                                'type'                    => 'Umum',
                                'category'                => 'Umum',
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
                                'provider'                => 'mytopupku',
                                'status'                  => $status,
                                'locked_status'           => 0,
                            ]);
                            $created++;
                        } catch (\Illuminate\Database\QueryException $e) {
                            // Duplicate entry — skip
                            $skipped++;
                            Log::warning("⚠️ [MYTOPUPKU SYNC] Duplicate code '{$code}', skip: " . $e->getMessage());
                        }
                    }
                }
            }

            Log::info("✅ [MYTOPUPKU SYNC] Selesai. Created: {$created}, Updated: {$synced}, Skipped: {$skipped}");

            return response()->json([
                'status'  => true,
                'message' => "Berhasil sinkronisasi produk MYTOPUPKU. Created: {$created}, Updated: {$synced}, Skipped: {$skipped}",
            ]);
        } catch (\Throwable $e) {
            Log::error('MYTOPUPKU Sync Error: ' . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Gagal sinkronisasi produk dari MYTOPUPKU.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 🔹 Ambil daftar brand/category dari MYTOPUPKU
     */
    public function getAvailableBrands()
    {
        $settings = Setting::all()->pluck('value', 'key');
        $apiKey   = $settings['mytopupku.api_key'] ?? null;
        $xApiKey  = $settings['mytopupku.x_api_key'] ?? null;

        if (!$apiKey || !$xApiKey) {
            return response()->json([
                'status'  => false,
                'message' => 'API Key MYTOPUPKU belum diatur.',
            ], 422);
        }

        try {
            $response = Http::withHeaders([
                'X-API-KEY'    => $xApiKey,
                'Content-Type' => 'application/json',
                'Accept'       => 'application/json',
            ])->post('https://api.mytopupku.com/api/v2/product', [
                'api_key'  => $apiKey,
                'currency' => 'IDR',
            ]);

            $json = $response->json();

            if (!($json['status'] ?? false)) {
                return response()->json([
                    'status'  => false,
                    'message' => $json['message'] ?? 'Gagal mengambil data',
                ], 400);
            }

            $products = $json['data'] ?? [];
            $brands   = collect($products)
                ->pluck('category')
                ->filter()
                ->unique()
                ->sort()
                ->values()
                ->all();

            return response()->json([
                'status' => true,
                'data'   => $brands,
            ]);
        } catch (\Throwable $e) {
            Log::error('MYTOPUPKU Brands Error: ' . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Gagal mengambil daftar brand.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
}
