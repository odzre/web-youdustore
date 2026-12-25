<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Game;
use App\Models\Product;
use App\Models\Profit;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class ProductButterflyshopController extends Controller
{
    private string $priceListUrl = 'https://api.butterflyshop.id/api/v2/product';

    /**
     * ============================
     * HELPER: Ambil Pricelist + Cache 1 Menit
     * ============================
     */
    private function getPricelistData(string $apiKey, string $secretToken)
    {
        return Cache::remember('butterflyshop_pricelist', now()->addMinutes(1), function () use ($apiKey, $secretToken) {
            $response = Http::timeout(60)->withHeaders([
                'X-API-KEY' => $secretToken,
            ])->get($this->priceListUrl, [
                'api_key' => $apiKey,
            ]);

            if (!$response->successful()) {
                $raw = $response->body();
                Log::error('❌ Butterflyshop Pricelist API Error: ' . $raw);
                throw new \Exception('Gagal mengambil pricelist dari Butterflyshop.');
            }

            $data = $response->json()['data'] ?? [];

            if (empty($data)) {
                Log::warning('⚠️ Butterflyshop pricelist kosong, tidak di-cache.');
                throw new \Exception('Response Butterflyshop kosong, cek API Key di Settings.');
            }

            Log::info('✅ Butterflyshop pricelist fetched: ' . count($data) . ' produk');

            return $data;
        });
    }

    /**
     * ============================
     * FUNGSI SYNC PRODUK
     * ============================
     */
    public function fetchProduct(Request $request)
    {
        $settings = Setting::all()->pluck('value', 'key')->toArray();
        $updateOnly = $request->boolean('update_only', false);

        $filterBrands = $request->input('brands', []);
        if (!is_array($filterBrands)) {
            $filterBrands = explode(',', $filterBrands);
        }

        $apiKey      = $settings['butterflyshop.api_key'] ?? null;
        $secretToken = $settings['butterflyshop.secret_token'] ?? null;

        if (!$apiKey || !$secretToken) {
            return response()->json([
                'status' => false,
                'message' => 'API Key atau Secret Token Butterflyshop belum diatur.',
            ], 422);
        }

        try {
            $products = $this->getPricelistData($apiKey, $secretToken);

            $totalProducts = count($products);
            $created = 0;
            $updated = 0;
            $skipped = 0;

            foreach ($products as $product) {
                $code   = $product['code'] ?? null;
                $title  = $product['serviceName'] ?? null;
                $brand  = $product['category'] ?? null;
                $price  = $product['price'] ?? 0;
                $status = isset($product['status']) && strtolower($product['status']) === 'active' ? 1 : 0;
                $type   = 'Umum';
                $cat    = 'Top Up';

                if (!empty($filterBrands) && !in_array($brand, $filterBrands)) {
                    continue;
                }

                if (!$code || !$title || !$brand || !$price) {
                    continue;
                }

                $game = Game::where('brand', $brand)->first();
                $profitRecord = $game ? Profit::where('game_id', $game->id)->first() : null;

                // Hitung profit, gunakan config default butterflyshop sebagai fallback jika belum diset khusus
                $profit          = ($price * ($profitRecord?->profit_percentage ?? $settings['butterflyshop.profit'] ?? 0)) / 100;
                $profitGold      = ($price * ($profitRecord?->profit_gold_percentage ?? $settings['butterflyshop.profit_gold'] ?? 0)) / 100;
                $profitPlatinum  = ($price * ($profitRecord?->profit_platinum_percentage ?? $settings['butterflyshop.profit_platinum'] ?? 0)) / 100;
                $profitReseller  = ($price * ($profitRecord?->profit_reseller_percentage ?? $settings['butterflyshop.profit_reseller'] ?? 0)) / 100;
                $profitGuest     = ($price * ($profitRecord?->profit_guest_percentage ?? $settings['butterflyshop.profit_guest'] ?? 0)) / 100;

                $sellingPrice         = ceil($price + $profit);
                $sellingPriceGold     = ceil($price + $profitGold);
                $sellingPricePlatinum = ceil($price + $profitPlatinum);
                $sellingPriceReseller = ceil($price + $profitReseller);
                $sellingPriceGuest    = ceil($price + $profitGuest);

                $existingProduct = Product::where('code', $code)
                    ->where('provider', 'Butterflyshop')
                    ->first();

                if ($existingProduct) {
                    if ($updateOnly) {

                        if ($existingProduct->locked_status) {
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
                            'type'                   => $type,
                            'status'                 => (($status == 1) ? $existingProduct->status : 0),
                        ]);
                        $updated++;
                    } else {
                        $skipped++;
                    }
                } else {
                    if (!$updateOnly) {
                        Product::create([
                            'code'                    => $code,
                            'title'                   => $title,
                            'brand'                   => $brand,
                            'type'                    => $type,
                            'category'                => $cat,
                            'type_transaction'        => 'otomatis',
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
                            'provider'                => 'Butterflyshop',
                            'status'                  => $status,
                            'locked_status'           => 0,
                        ]);
                        $created++;
                    }
                }
            }

            Log::info("Butterflyshop sync done: total={$totalProducts}, created={$created}, updated={$updated}, skipped={$skipped}");

            return response()->json([
                'status' => true,
                'message' => "Berhasil sinkronisasi Butterflyshop. Total API: {$totalProducts}, Created: {$created}, Updated: {$updated}, Skipped: {$skipped}",
            ]);
        } catch (\Throwable $e) {
            Log::error('Butterflyshop Sync Error: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Gagal sinkronisasi produk dari Butterflyshop.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * ============================
     * FUNGSI GET BRANDS
     * ============================
     */
    public function getAvailableBrands()
    {
        $settings = Setting::all()->pluck('value', 'key');
        $apiKey      = $settings['butterflyshop.api_key'] ?? null;
        $secretToken = $settings['butterflyshop.secret_token'] ?? null;

        if (!$apiKey || !$secretToken) {
            return response()->json([
                'status' => false,
                'message' => 'API Key atau Secret Token Butterflyshop belum diatur.',
            ], 422);
        }

        try {
            $products = $this->getPricelistData($apiKey, $secretToken);

            $brands = collect($products)
                ->pluck('category') // Brand ada di field category menurut docs API
                ->filter(fn($b) => filled($b))
                ->unique()
                ->sort()
                ->values();

            return response()->json([
                'status' => true,
                'brands' => $brands,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => 'Gagal mengambil daftar brand Butterflyshop.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
