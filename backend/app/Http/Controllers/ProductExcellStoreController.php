<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\Product;
use App\Models\Profit;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ProductExcellStoreController extends Controller
{
    /**
     * ✅ Ambil daftar kategori unik dari field "kategori"
     */
    public function getAvailableBrands()
    {
        $settings = Setting::all()->pluck('value', 'key')->toArray();
        $apiKey = $settings['excellstore.api_key'] ?? null;

        if (!$apiKey) {
            return response()->json([
                'status' => false,
                'message' => 'API Key ExcellStore belum diatur.',
            ], 422);
        }

        try {
            $response = Http::asForm()->post('https://excellstore.id/api/service', [
                'api_key' => $apiKey,
            ]);

            $json = $response->json();

            if (!($json['status'] ?? false)) {
                return response()->json([
                    'status' => false,
                    'message' => $json['msg'] ?? 'Gagal mengambil kategori dari ExcellStore.',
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
            Log::error('ExcellStore getAvailableBrands Error: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'Terjadi kesalahan saat mengambil kategori ExcellStore.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function getAvailableCategories()
    {
        return $this->getAvailableBrands();
    }

    /**
     * ✅ Sinkronisasi produk dari ExcellStore
     */
    public function fetchProduct(Request $request)
    {
        $settings = Setting::all()->pluck('value', 'key')->toArray();
        $apiKey = $settings['excellstore.api_key'] ?? null;

        if (!$apiKey) {
            return response()->json([
                'status' => false,
                'message' => 'API Key ExcellStore belum diatur.',
            ], 422);
        }

        $updateOnly = $request->boolean('update_only', false);
        $filterBrands = $request->input('brands', []);
        if (!is_array($filterBrands)) {
            $filterBrands = explode(',', $filterBrands);
        }

        try {
            $response = Http::asForm()->post('https://excellstore.id/api/service', [
                'api_key' => $apiKey,
            ]);

            $json = $response->json();

            if (!($json['status'] ?? false) || empty($json['data'])) {
                Log::error('ExcellStore Invalid Response: ' . $response->body());
                return response()->json([
                    'status' => false,
                    'message' => $json['msg'] ?? 'Gagal mengambil data produk dari ExcellStore.',
                ], 400);
            }

            $products = $json['data'];
            $count = 0;

            foreach ($products as $item) {
                $code   = $item['id'] ?? null;
                $title  = $item['nama_layanan'] ?? null;
                $brand  = $item['kategori'] ?? 'Umum';
                $price  = (float)($item['harga'] ?? 0);
                $isActive = ($item['status'] ?? '') === 'aktif';
                $status = $isActive ? 1 : 0;

                // ✅ skip kategori yang tidak dipilih
                if (!empty($filterBrands) && !in_array($brand, $filterBrands)) {
                    continue;
                }

                // ✅ skip produk tidak aktif saat create awal
                if (!$updateOnly && !$isActive) {
                    continue;
                }

                if (!$code || !$title || !$price) continue;

                // 🔹 ambil profit & game terkait
                $game = Game::where('brand', $brand)->first();
                $profitRecord = $game ? Profit::where('game_id', $game->id)->first() : null;

                $profitPersen      = (float)($profitRecord?->profit_percentage ?? $settings['excellstore.profit'] ?? 0);
                $profitGoldPersen  = (float)($profitRecord?->profit_gold_percentage ?? $settings['excellstore.profit_gold'] ?? 0);
                $profitPlatPersen  = (float)($profitRecord?->profit_platinum_percentage ?? $settings['excellstore.profit_platinum'] ?? 0);
                $profitResellerPersen = (float)($profitRecord?->profit_reseller_percentage ?? $settings['excellstore.profit_reseller'] ?? 0);
                $profitGuestPersen = (float)($profitRecord?->profit_guest_percentage ?? $settings['excellstore.profit_guest'] ?? 0);

                $sellingPrice         = ceil($price + ($price * $profitPersen / 100));
                $sellingPriceGold     = ceil($price + ($price * $profitGoldPersen / 100));
                $sellingPricePlatinum = ceil($price + ($price * $profitPlatPersen / 100));
                $sellingPriceReseller = ceil($price + ($price * $profitResellerPersen / 100));
                $sellingPriceGuest    = ceil($price + ($price * $profitGuestPersen / 100));

                $existing = Product::where('code', $code)
                    ->where('provider', 'excellstore')
                    ->first();

                if ($existing) {
                    // ✅ update harga, profit, dan status (jika berubah)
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
                        // ✅ hanya create produk aktif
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
                            'provider'                => 'excellstore',
                            'status'                  => $status,
                            'locked_status'           => 0,
                        ]);
                    }
                }

                $count++;
            }

            return response()->json([
                'status'  => true,
                'message' => "✅ Berhasil sinkronisasi {$count} produk dari ExcellStore.",
            ]);
        } catch (\Throwable $e) {
            Log::error('ExcellStore Sync Error: ' . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Gagal sinkronisasi produk dari ExcellStore.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
}
