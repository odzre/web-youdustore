<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\Product;
use App\Models\Profit;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ProductVipResellerController extends Controller
{
    /**
     * Sinkronisasi produk VIP Reseller
     * Bisa pilih source: "game" atau "prepaid"
     */
    public function fetchProduct(Request $request)
    {
        $settings   = Setting::all()->pluck('value', 'key')->toArray();
        $updateOnly = $request->boolean('update_only', false);

        $filterBrands = $request->input('brands', []);
        if (!is_array($filterBrands)) {
            $filterBrands = explode(',', $filterBrands);
        }

        $source = $request->input('source', 'game'); // default game
        $apiId  = $settings['vipreseller.api_id'] ?? null;
        $apiKey = $settings['vipreseller.api_key'] ?? null;

        if (!$apiId || !$apiKey) {
            return response()->json([
                'status'  => false,
                'message' => 'API ID atau API Key VIP Reseller belum diatur.',
            ], 422);
        }

        try {
            // tentukan endpoint sesuai pilihan
            $endpoint = $source === 'prepaid'
                ? 'https://vip-reseller.co.id/api/prepaid'
                : 'https://vip-reseller.co.id/api/game-feature';

            $response = Http::asForm()->post($endpoint, [
                'key'  => $apiKey,
                'sign' => md5($apiId . $apiKey),
                'type' => 'services',
                'filter_status' => 'available',
            ]);

            $json = $response->json();

            if (!($json['result'] ?? false)) {
                return response()->json([
                    'status'  => false,
                    'message' => $json['message'] ?? 'Gagal mengambil data dari API VIP',
                ], 400);
            }

            $products = $json['data'] ?? [];

            foreach ($products as $item) {
                $code   = $item['code'] ?? null;
                $title  = $item['name'] ?? null;
                $brand  = $source === 'prepaid'
                    ? ($item['brand'] ?? null)
                    : ($item['game'] ?? null);

                $price    = (float)($item['price']['basic'] ?? 0);
                $status   = ($item['status'] ?? '') === 'available' ? 1 : 0;
                $category = $item['category'] ?? 'Umum';

                // filter brand
                if (!empty($filterBrands) && !in_array($brand, $filterBrands)) {
                    continue;
                }

                if (!$code || !$title || !$brand || !$price) {
                    continue;
                }

                // cari data profit default / khusus per game
                $game         = Game::where('brand', $brand)->first();
                $profitRecord = $game ? Profit::where('game_id', $game->id)->first() : null;

                $profit          = ($price * ($profitRecord?->profit_percentage ?? $settings['vipreseller.profit'] ?? 0)) / 100;
                $profitGold      = ($price * ($profitRecord?->profit_gold_percentage ?? $settings['vipreseller.profit_gold'] ?? 0)) / 100;
                $profitPlatinum  = ($price * ($profitRecord?->profit_platinum_percentage ?? $settings['vipreseller.profit_platinum'] ?? 0)) / 100;
                $profitReseller  = ($price * ($profitRecord?->profit_reseller_percentage ?? $settings['vipreseller.profit_reseller'] ?? 0)) / 100;
                $profitGuest     = ($price * ($profitRecord?->profit_guest_percentage ?? $settings['vipreseller.profit_guest'] ?? 0)) / 100;

                $sellingPrice         = ceil($price + $profit);
                $sellingPriceGold     = ceil($price + $profitGold);
                $sellingPricePlatinum = ceil($price + $profitPlatinum);
                $sellingPriceReseller = ceil($price + $profitReseller);
                $sellingPriceGuest    = ceil($price + $profitGuest);
                $type = $source === 'prepaid' ? 'Prepaid' : 'Umum';

                $existingProduct = Product::where('code', $code)
                    ->where('provider', 'vipreseller')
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
                            'status'                 => (($status == 1) ? $existingProduct->status : 0),
                        ]);
                    }
                } else {
                    if (!$updateOnly) {
                        Product::create([
                            'code'                    => $code,
                            'title'                   => $title,
                            'brand'                   => $brand,
                            'type'                    => $type,
                            'category'                => $category,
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
                            'description'             => $item['note'] ?? null,
                            'type_transaction'        => 'otomatis',
                            'provider'                => 'vipreseller',
                            'status'                  => $status,
                            'locked_status'           => 0,
                        ]);
                    }
                }
            }

            return response()->json([
                'status'  => true,
                'message' => "Berhasil sinkronisasi produk VIP Reseller ($source).",
            ]);
        } catch (\Throwable $e) {
            Log::error('VIP Sync Error: ' . $e->getMessage());

            return response()->json([
                'status'  => false,
                'message' => 'Gagal sinkronisasi produk dari VIP Reseller.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    // 🔹 Ambil daftar brand GAME dari VIP Reseller
    public function getAvailableBrands()
    {
        $settings = Setting::all()->pluck('value', 'key');
        $apiId    = $settings['vipreseller.api_id'] ?? null;
        $apiKey   = $settings['vipreseller.api_key'] ?? null;

        if (!$apiId || !$apiKey) {
            return response()->json([
                'status'  => false,
                'message' => 'API VIP Reseller belum dikonfigurasi.',
            ], 422);
        }

        try {
            // 🧠 Cache selama 10 menit agar tidak panggil API berulang kali
            $brands = cache()->remember('vipreseller_brands_game', now()->addMinutes(10), function () use ($apiKey, $apiId) {
                $response = Http::asForm()->post('https://vip-reseller.co.id/api/game-feature', [
                    'key'           => $apiKey,
                    'sign'          => md5($apiId . $apiKey),
                    'type'          => 'services',
                    'filter_status' => 'available',
                ]);

                $data = $response->json();
                $brands = collect($data['data'] ?? [])
                    ->pluck('game')
                    ->filter(fn($brand) => filled($brand))
                    ->unique()
                    ->sort()
                    ->values();

                return $brands->toArray();
            });

            return response()->json([
                'status' => true,
                'brands' => $brands,
                'cached' => true, // opsional: info bahwa ini dari cache
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Gagal mengambil data brand (game-feature)',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }


    // 🔹 Ambil daftar brand PREPAID dari VIP Reseller
    public function getAvailablePrepaidBrands()
    {
        $settings = Setting::all()->pluck('value', 'key');
        $apiId    = $settings['vipreseller.api_id'] ?? null;
        $apiKey   = $settings['vipreseller.api_key'] ?? null;

        if (!$apiId || !$apiKey) {
            return response()->json([
                'status'  => false,
                'message' => 'API VIP Reseller belum dikonfigurasi.',
            ], 422);
        }

        try {
            // ⚡ Cache selama 10 menit
            $brands = cache()->remember('vipreseller_brands_prepaid', now()->addMinutes(10), function () use ($apiKey, $apiId) {
                $response = Http::asForm()->post('https://vip-reseller.co.id/api/prepaid', [
                    'key'           => $apiKey,
                    'sign'          => md5($apiId . $apiKey),
                    'type'          => 'services',
                    'filter_status' => 'available',
                ]);

                $json = $response->json();

                $brands = collect($json['data'] ?? [])
                    ->map(function ($item) {
                        if (!empty($item['brand'])) return $item['brand'];
                        if (!empty($item['category'])) return $item['category'];
                        return $item['name'] ?? null;
                    })
                    ->filter(fn($b) => filled($b))
                    ->unique()
                    ->sort()
                    ->values();

                return $brands->toArray();
            });

            return response()->json([
                'status' => true,
                'brands' => $brands,
                'cached' => true,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Gagal mengambil data brand (prepaid)',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
}
