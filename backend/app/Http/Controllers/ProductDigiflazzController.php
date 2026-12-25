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

class ProductDigiflazzController extends Controller
{
    private string $priceListUrl = 'https://api.digiflazz.com/v1/price-list';

    /**
     * ============================
     * HELPER: Ambil Pricelist + Cache 30 Menit
     * ============================
     */
    private function getPricelistData(string $username, string $apiKey)
    {
        $signature = sha1($username . $apiKey . 'pricelist');

        return Cache::remember('digiflazz_pricelist', now()->addMinutes(10), function () use ($username, $signature) {
            $response = Http::timeout(60)->post($this->priceListUrl, [
                'cmd' => 'prepaid',
                'username' => $username,
                'sign' => $signature,
            ]);

            if (!$response->successful()) {
                $raw = $response->body();
                Log::error('❌ Pricelist API Error: ' . $raw);

                throw new \Exception('Gagal mengambil pricelist dari Digiflazz.');
            }

            $data = $response->json()['data'] ?? [];

            // Jangan cache jika response kosong
            if (empty($data)) {
                Log::warning('⚠️ Digiflazz pricelist kosong, tidak di-cache.');
                throw new \Exception('Response Digiflazz kosong, cek username/apikey di Settings.');
            }

            Log::info('✅ Digiflazz pricelist fetched: ' . count($data) . ' produk');

            return $data;
        });
    }

    /**
     * ============================
     * FUNGSI SYNC PRODUK (TIDAK DIUBAH)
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

        $username = $settings['digi.username'] ?? null;
        $apiKey   = $settings['digi.apikey'] ?? null;

        if (!$username || !$apiKey) {
            return response()->json([
                'status' => false,
                'message' => 'Username atau API Key Digiflazz belum diatur.',
            ], 422);
        }

        try {
            // 🔥 Ambil data via CACHE — tidak kena rate-limit 83
            $products = $this->getPricelistData($username, $apiKey);

            $totalProducts = count($products);
            $created = 0;
            $updated = 0;
            $skipped = 0;

            foreach ($products as $product) {
                $code   = $product['buyer_sku_code'] ?? null;
                $title  = $product['product_name'] ?? null;
                $brand  = $product['brand'] ?? null;
                $price  = $product['price'] ?? 0;
                $status = isset($product['seller_product_status']) && $product['seller_product_status'] === true ? 1 : 0;
                $type   = $product['type'] ?? 'Umum';      // ✅ Type dari Digiflazz (Umum, Special, dll)
                $cat    = $product['category'] ?? 'Top Up'; // ✅ Category dari Digiflazz (Games, Data, Pulsa, dll)

                // 🎯 Filter brand
                if (!empty($filterBrands) && !in_array($brand, $filterBrands)) {
                    continue;
                }

                if (!$code || !$title || !$brand || !$price) {
                    continue;
                }

                $game = Game::where('brand', $brand)->first();
                $profitRecord = $game ? Profit::where('game_id', $game->id)->first() : null;

                $profit          = ($price * ($profitRecord?->profit_percentage ?? $settings['digi.profit'] ?? 0)) / 100;
                $profitGold      = ($price * ($profitRecord?->profit_gold_percentage ?? $settings['digi.profit_gold'] ?? 0)) / 100;
                $profitPlatinum  = ($price * ($profitRecord?->profit_platinum_percentage ?? $settings['digi.profit_platinum'] ?? 0)) / 100;
                $profitReseller  = ($price * ($profitRecord?->profit_reseller_percentage ?? $settings['digi.profit_reseller'] ?? 0)) / 100;
                $profitGuest     = ($price * ($profitRecord?->profit_guest_percentage ?? $settings['digi.profit_guest'] ?? 0)) / 100;

                $sellingPrice         = ceil($price + $profit);
                $sellingPriceGold     = ceil($price + $profitGold);
                $sellingPricePlatinum = ceil($price + $profitPlatinum);
                $sellingPriceReseller = ceil($price + $profitReseller);
                $sellingPriceGuest    = ceil($price + $profitGuest);

                $existingProduct = Product::where('code', $code)
                    ->where('provider', 'Digiflazz')
                    ->first();

                if ($existingProduct) {
                    if ($updateOnly) {

                        // JIKA DIKUNCI — SKIP SEMUA UPDATE
                        if ($existingProduct->locked_status) {
                            continue;
                        }

                        // JIKA TIDAK DIKUNCI — UPDATE FULL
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
                            'provider'                => 'Digiflazz',
                            'status'                  => $status,
                            'locked_status'           => 0,
                        ]);
                        $created++;
                    }
                }
            }

            Log::info("Digiflazz sync done: total={$totalProducts}, created={$created}, updated={$updated}, skipped={$skipped}");

            return response()->json([
                'status' => true,
                'message' => "Berhasil sinkronisasi Digiflazz. Total API: {$totalProducts}, Created: {$created}, Updated: {$updated}, Skipped: {$skipped}",
            ]);
        } catch (\Throwable $e) {
            Log::error('Digiflazz Sync Error: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Gagal sinkronisasi produk dari Digiflazz.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * ============================
     * FUNGSI GET BRANDS (TIDAK DIUBAH)
     * ============================
     */
    public function getAvailableBrands()
    {
        $settings = Setting::all()->pluck('value', 'key');
        $username = $settings['digi.username'] ?? null;
        $apiKey   = $settings['digi.apikey'] ?? null;

        if (!$username || !$apiKey) {
            return response()->json([
                'status' => false,
                'message' => 'Username atau API Key Digiflazz belum diatur.',
            ], 422);
        }

        try {
            // 🔥 BRAND juga dari cache pricelist
            $products = $this->getPricelistData($username, $apiKey);

            $brands = collect($products)
                ->pluck('brand')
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
                'message' => 'Gagal mengambil daftar brand Digiflazz.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
