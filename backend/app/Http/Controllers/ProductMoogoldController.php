<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Game;
use App\Models\Product;
use App\Models\Profit;
use App\Models\Setting;

class ProductMoogoldController extends Controller
{
    /**
     * Sinkronisasi produk MooGold
     */
    public function fetchProduct(Request $request)
    {
        ini_set('max_execution_time', 300);
        set_time_limit(300);

        $settings   = Setting::all()->pluck('value', 'key')->toArray();
        $partnerId  = $settings['moogold.partner'] ?? null;
        $secretKey  = $settings['moogold.secret'] ?? null;
        $rate       = (float) ($settings['moogold.exchange_rate'] ?? 3953);

        if (!$partnerId || !$secretKey) {
            return response()->json([
                'status' => false,
                'message' => 'Partner ID / Secret Key MooGold belum diatur.',
            ], 422);
        }

        $updateOnly   = $request->boolean('update_only', false);
        $categoryId   = $request->input('category_id', 50);
        $productIds   = $request->input('product_id');

        try {
            // 🔹 Ambil list produk MooGold
            $products = $this->listProducts($partnerId, $secretKey, $categoryId);

            /**
             * ⭐ OPTIMASI #1 — Filter dulu produk yang user pilih
             * Tidak semua produk MooGold perlu diproses.
             */
            if ($productIds) {
                $products = array_filter(
                    $products,
                    fn($p) =>
                    in_array($p['ID'], (array)$productIds)
                );
            }

            foreach ($products as $p) {

                // ⭐ OPTIMASI #2 — Turunkan throttle jadi 20ms
                usleep(20000);

                $productId = $p['ID'] ?? null;
                if (!$productId) continue;


                $detail = $this->productDetail($partnerId, $secretKey, $productId);

                if (empty($detail)) {
                    continue;
                }

                $brand      = $detail['Product_Name'] ?? 'Unknown';
                $image      = $detail['Image_URL'] ?? null;
                $variations = $detail['Variation'] ?? [];

                // ⭐ FIX — Produk tanpa variation
                if (empty($variations)) {
                    $priceUsd = (float) ($detail['Price'] ?? 0);
                    $variations = [[
                        'variation_id'    => $productId,
                        'variation_name'  => $brand,
                        'variation_price' => $priceUsd,
                    ]];
                }

                // ⭐ FIX — Normalisasi brand
                $normalizedBrand = preg_replace('/\(.+\)/', '', $brand);
                $normalizedBrand = trim($normalizedBrand);

                $game = Game::where('brand', $normalizedBrand)->first();
                $profitRecord = $game ? Profit::where('game_id', $game->id)->first() : null;

                /**
                 * ⭐ OPTIMASI #3 — Kurangi DB hit
                 */
                $existingProducts = Product::where('provider', 'Moogold')
                    ->whereIn('code', array_column($variations, 'variation_id'))
                    ->get()
                    ->keyBy('code');

                foreach ($variations as $v) {

                    $code     = (string) $v['variation_id'];
                    $rawTitle = $v['variation_name'] ?? '';

                    $title = preg_replace('/^' . preg_quote($brand, '/') . '\s*-\s*/', '', $rawTitle);
                    $title = preg_replace('/\s*\(#\d+\)$/', '', $title);

                    $priceUsd = (float) ($v['variation_price'] ?? 0);


                    $modalRate   = (float) ($settings['moogold.exchange_rate'] ?? 3500);
                    $rateBasic   = (float) ($settings['moogold.profit_rate_basic'] ?? 4100);
                    $rateGold    = (float) ($settings['moogold.profit_rate_gold'] ?? 4050);
                    $ratePlat    = (float) ($settings['moogold.profit_rate_platinum'] ?? 4000);
                    $rateReseller = (float) ($settings['moogold.profit_rate_reseller'] ?? $ratePlat);
                    $rateGuest   = (float) ($settings['moogold.profit_rate_guest'] ?? $rateBasic);


                    $modalIDR = $priceUsd * $modalRate;


                    $sellingPrice         = ceil($priceUsd * $rateBasic);
                    $sellingPriceGold     = ceil($priceUsd * $rateGold);
                    $sellingPricePlatinum = ceil($priceUsd * $ratePlat);
                    $sellingPriceReseller = ceil($priceUsd * $rateReseller);
                    $sellingPriceGuest    = ceil($priceUsd * $rateGuest);

                    // Profit dihitung otomatis (selisih)
                    $profit         = $sellingPrice         - $modalIDR;
                    $profitGold     = $sellingPriceGold     - $modalIDR;
                    $profitPlatinum = $sellingPricePlatinum - $modalIDR;
                    $profitReseller = $sellingPriceReseller - $modalIDR;
                    $profitGuest    = $sellingPriceGuest    - $modalIDR;

                    // Harga seller_price = modal IDR
                    $price = $modalIDR;


                    $existing = $existingProducts[$code] ?? null;


                    if ($existing) {
                        if ($updateOnly) {

                            // Update HARGA selalu (baik locked atau tidak)
                            $existing->fill([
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
                            ]);

                            // Status tidak diubah otomatis saat update:
                            // jangan aktifkan ulang produk yang sudah dinonaktifkan admin.

                            $existing->save();
                        }
                    } else {
                        if (!$updateOnly) {
                            Product::create([
                                'code'                   => $code,
                                'title'                  => $title,
                                'brand'                  => $brand,
                                'type'                   => 'Umum',
                                'category'               => 'Top Up',
                                'type_transaction'       => 'otomatis',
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
                                'description'            => null,
                                'provider'               => 'Moogold',
                                'status'                 => 1,
                                'locked_status'          => 0,
                            ]);
                        }
                    }
                }
            }
            Log::info("SYNC MOOgold SELESAI");

            return response()->json([
                'status' => true,
                'message' => '✅ Sinkronisasi produk MooGold selesai.'
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => 'Gagal sync produk MooGold.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * 🔹 Ambil daftar kategori MooGold
     */
    public function getAvailableCategories()
    {
        $categories = [
            50   => 'Direct Top-Up',
            51   => 'Gift Cards',
            538  => 'Google Play',
            874  => 'Netflix',
            993  => 'Steam',
            3563 => 'Roblox',
            451  => 'Razer Gold',
            765  => 'PSN',
            3154 => 'XBox Gift Card',
            3737 => 'Nintendo Gift Card',
            1444 => 'Apple Music',
            2433 => 'iTunes Gift Card',
            1223 => 'League of Legends',
            992  => 'Spotify',
            1391 => 'Amazon Gift Cards',
        ];

        return response()->json([
            'status' => true,
            'categories' => $categories,
        ]);
    }

    /**
     * 🔹 Ambil produk berdasarkan kategori (dropdown)
     */
    public function getProductsByCategory(Request $request)
    {
        $settings  = Setting::all()->pluck('value', 'key')->toArray();
        $partnerId = $settings['moogold.partner'] ?? null;
        $secretKey = $settings['moogold.secret'] ?? null;
        $categoryId = $request->input('category_id');

        if (!$partnerId || !$secretKey || !$categoryId) {
            return response()->json([
                'status' => false,
                'message' => 'Partner ID / Secret Key / Category ID tidak valid',
            ], 422);
        }

        try {
            $products = $this->listProducts($partnerId, $secretKey, $categoryId);

            $dropdown = collect($products)
                ->mapWithKeys(fn($p) => [$p['ID'] => $p['post_title']])
                ->toArray();

            return response()->json([
                'status' => true,
                'products' => $dropdown,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => 'Exception',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Helper: list product MooGold
     */
    private function listProducts($partnerId, $secretKey, $categoryId)
    {
        $path = "product/list_product";
        $timestamp = time();
        $payload = json_encode(['path' => $path, 'category_id' => $categoryId]);

        $signature = hash_hmac('SHA256', $payload . $timestamp . $path, $secretKey);
        $basicAuth = base64_encode($partnerId . ':' . $secretKey);

        $res = Http::withOptions([
            'timeout' => 10,
            'connect_timeout' => 5,
        ])->withHeaders([
            'Authorization' => 'Basic ' . $basicAuth,
            'auth' => $signature,
            'timestamp' => $timestamp,
        ])->post("https://moogold.com/wp-json/v1/api/{$path}", [
            'path' => $path,
            'category_id' => $categoryId,
        ]);

        return $res->successful() ? $res->json() : [];
    }

    /**
     * Helper: detail product MooGold
     */
    private function productDetail($partnerId, $secretKey, $productId)
    {
        $path = "product/product_detail";
        $timestamp = time();
        $payload = json_encode(['path' => $path, 'product_id' => $productId]);

        $signature = hash_hmac('SHA256', $payload . $timestamp . $path, $secretKey);
        $basicAuth = base64_encode($partnerId . ':' . $secretKey);

        $res = Http::withOptions([
            'timeout' => 10,
            'connect_timeout' => 5,
        ])->withHeaders([
            'Authorization' => 'Basic ' . $basicAuth,
            'auth' => $signature,
            'timestamp' => $timestamp,
        ])->post("https://moogold.com/wp-json/v1/api/{$path}", [
            'path'    => $path,
            'product_id' => $productId,
        ]);

        return $res->successful() ? $res->json() : [];
    }
}
