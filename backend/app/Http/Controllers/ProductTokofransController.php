<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\Product;
use App\Models\Profit;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ProductTokofransController extends Controller
{
    /**
     * ✅ Ambil daftar kategori unik dari field "kategori"
     */
    public function getAvailableBrands()
    {
        $settings = Setting::all()->pluck('value', 'key')->toArray();
        $apiKey = $settings['tokofrans.api_key'] ?? null;

        if (!$apiKey) {
            return response()->json([
                'status' => false,
                'message' => 'API Key Tokofrans belum diatur.',
            ], 422);
        }

        try {
            $response = Http::asForm()->post('https://tokofrans.com/api/service', [
                'api_key' => $apiKey,
            ]);

            $json = $response->json();

            if (!($json['status'] ?? false)) {
                return response()->json([
                    'status' => false,
                    'message' => $json['msg'] ?? 'Gagal mengambil kategori dari Tokofrans.',
                ], 400);
            }

            $brands = collect($json['data'])
                ->pluck('kategori')
                ->filter(fn($v) => filled($v))
                ->unique()
                ->sort()
                ->values();

            return response()->json([
                'status' => true,
                'brands' => $brands,
            ]);
        } catch (\Throwable $e) {
            Log::error('Tokofrans getAvailableBrands Error: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'Terjadi kesalahan saat mengambil kategori Tokofrans.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function getAvailableCategories()
    {
        return $this->getAvailableBrands();
    }

    /**
     * ✅ Sinkronisasi produk dari Tokofrans
     */
    public function fetchProduct(Request $request)
    {
        $settings = Setting::all()->pluck('value', 'key')->toArray();
        $apiKey = $settings['tokofrans.api_key'] ?? null;

        if (!$apiKey) {
            return response()->json([
                'status' => false,
                'message' => 'API Key Tokofrans belum diatur.',
            ], 422);
        }

        $updateOnly = $request->boolean('update_only', false);
        $filterBrands = $request->input('brands', []);
        if (!is_array($filterBrands)) {
            $filterBrands = explode(',', $filterBrands);
        }

        try {
            $response = Http::asForm()->post('https://tokofrans.com/api/service', [
                'api_key' => $apiKey,
            ]);

            $json = $response->json();

            if (!($json['status'] ?? false) || empty($json['data'])) {
                Log::error('Tokofrans Invalid Response: ' . $response->body());
                return response()->json([
                    'status' => false,
                    'message' => $json['msg'] ?? 'Gagal mengambil data produk dari Tokofrans.',
                ], 400);
            }

            $products = $json['data'];
            $count = 0;

            foreach ($products as $item) {
                $code     = $item['id'] ?? null;
                $title    = $item['nama_layanan'] ?? null;
                $brand    = $item['kategori'] ?? 'Umum';
                $price    = (float) ($item['harga_pro'] ?? 0);
                $isActive = ($item['status'] ?? '') === 'aktif';
                $status   = $isActive ? 1 : 0;

                // ✅ skip kategori yang tidak dipilih
                $brandNormalized = strtolower(trim($brand));
                $filterNormalized = array_map(
                    fn($b) => strtolower(trim($b)),
                    $filterBrands
                );

                if (!empty($filterNormalized) && !in_array($brandNormalized, $filterNormalized)) {
                    continue;
                }

                // ✅ skip produk tidak aktif saat create awal
                if (!$updateOnly && !$isActive) {
                    continue;
                }

                if (!$code || !$title || !$price) {
                    continue;
                }

                // 🔹 ambil profit & game terkait
                $game = Game::where('brand', $brand)->first();
                $profitRecord = $game
                    ? Profit::where('game_id', $game->id)->first()
                    : null;

                $profitPersen = (float) (
                    $profitRecord?->profit_percentage
                    ?? $settings['tokofrans.profit']
                    ?? 0
                );

                $profitGoldPersen = (float) (
                    $profitRecord?->profit_gold_percentage
                    ?? $settings['tokofrans.profit_gold']
                    ?? 0
                );

                $profitPlatPersen = (float) (
                    $profitRecord?->profit_platinum_percentage
                    ?? $settings['tokofrans.profit_platinum']
                    ?? 0
                );

                $profitResellerPersen = (float) (
                    $profitRecord?->profit_reseller_percentage
                    ?? $settings['tokofrans.profit_reseller']
                    ?? 0
                );

                $profitGuestPersen = (float) (
                    $profitRecord?->profit_guest_percentage
                    ?? $settings['tokofrans.profit_guest']
                    ?? 0
                );

                $sellingPrice = ceil($price + ($price * $profitPersen / 100));
                $sellingPriceGold = ceil($price + ($price * $profitGoldPersen / 100));
                $sellingPricePlatinum = ceil($price + ($price * $profitPlatPersen / 100));
                $sellingPriceReseller = ceil($price + ($price * $profitResellerPersen / 100));
                $sellingPriceGuest = ceil($price + ($price * $profitGuestPersen / 100));

                $existing = Product::where('code', $code)
                    ->where('provider', 'tokofrans')
                    ->first();

                if ($existing) {
                    // ✅ update harga, profit, dan status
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
                            'type_transaction'        => 'otomatis',
                            'provider'                => 'tokofrans',
                            'status'                  => $status,
                            'locked_status'           => 0,
                        ]);
                    }
                }

                $count++;
            }

            return response()->json([
                'status'  => true,
                'message' => "✅ Berhasil sinkronisasi {$count} produk dari Tokofrans.",
            ]);
        } catch (\Throwable $e) {
            Log::error('Tokofrans Sync Error: ' . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Gagal sinkronisasi produk dari Tokofrans.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
}
