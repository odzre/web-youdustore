<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Product;
use App\Models\Game;
use App\Models\Profit;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class ProductGamezoneController extends Controller
{
    private string $baseUrl = 'https://gamezoneshop.id';

    // =========================================================
    //  🔧 HELPER: Ambil semua layanan dari Gamezone (cache 30 mnt)
    // =========================================================

    private function getServices(string $apiKey): array
    {
        return Cache::remember('gamezone_services', now()->addMinute(), function () use ($apiKey) {
            $response = Http::asForm()->timeout(60)->post("{$this->baseUrl}/api/service", [
                'api_key' => $apiKey,
            ]);

            if (!$response->successful()) {
                throw new \Exception('Gagal mengambil layanan dari GamezoneShop. HTTP ' . $response->status());
            }

            $data = $response->json();

            if (!($data['status'] ?? false)) {
                throw new \Exception($data['msg'] ?? 'Response Gamezone tidak valid.');
            }

            $services = $data['data'] ?? [];

            if (empty($services)) {
                throw new \Exception('Data layanan Gamezone kosong, cek API key di Settings.');
            }

            Log::info('✅ [GAMEZONE] Services fetched: ' . count($services) . ' produk');

            return $services;
        });
    }

    // =========================================================
    //  🔄 SYNC PRODUK (create / update)
    // =========================================================

    public function fetchProduct(Request $request)
    {
        $settings    = Setting::all()->pluck('value', 'key')->toArray();
        $updateOnly  = $request->boolean('update_only', false);

        // Filter kategori (opsional)
        $filterKategori = $request->input('kategori', []);
        if (!is_array($filterKategori)) {
            $filterKategori = explode(',', $filterKategori);
        }
        $filterKategori = array_filter(array_map('trim', $filterKategori));

        $apiKey = $settings['gamezone.apikey'] ?? null;

        if (!$apiKey) {
            return response()->json([
                'status'  => false,
                'message' => 'API Key GamezoneShop belum diatur di Settings.',
            ], 422);
        }

        // Pilih base price tier dari setting (harga / harga_gold / harga_silver / harga_pro)
        $basePriceTier = $settings['gamezone.base_price'] ?? 'harga';
        $allowedTiers  = ['harga', 'harga_gold', 'harga_silver', 'harga_pro'];
        if (!in_array($basePriceTier, $allowedTiers)) {
            $basePriceTier = 'harga';
        }

        try {
            $services     = $this->getServices($apiKey);
            $total        = count($services);
            $created      = 0;
            $updated      = 0;
            $skipped      = 0;

            // Ambil profit global dari settings
            $profitPct          = (float) ($settings['gamezone.profit']          ?? 0);
            $profitGoldPct      = (float) ($settings['gamezone.profit_gold']     ?? 0);
            $profitPlatinumPct  = (float) ($settings['gamezone.profit_platinum'] ?? 0);
            $profitResellerPct  = (float) ($settings['gamezone.profit_reseller'] ?? 0);
            $profitGuestPct     = (float) ($settings['gamezone.profit_guest']    ?? 0);

            foreach ($services as $service) {
                $serviceId   = $service['id']          ?? null;
                $nama        = $service['nama_layanan'] ?? null;
                $kategori    = $service['kategori']    ?? 'Lainnya';
                $statusApi   = $service['status']      ?? 'aktif';

                // -------- Filter kategori --------
                if (!empty($filterKategori) && !in_array($kategori, $filterKategori)) {
                    continue;
                }

                if (!$serviceId || !$nama) {
                    continue;
                }

                // -------- Harga dasar sesuai tier --------
                $price = (int) ($service[$basePriceTier] ?? $service['harga'] ?? 0);
                if ($price <= 0) {
                    continue;
                }

                // -------- Status --------
                $status = (strtolower($statusApi) === 'aktif') ? 1 : 0;

                // -------- Profit per game (Profit model) --------
                // Brand = kategori dari Gamezone (misal "Mobile Legend [ khusus id Indonesia ]")
                $brand = $kategori;
                $game  = Game::where('brand', $brand)->first();
                $profitRecord = $game ? Profit::where('game_id', $game->id)->first() : null;

                $profit         = ($price * ($profitRecord?->profit_percentage         ?? $profitPct))          / 100;
                $profitGold     = ($price * ($profitRecord?->profit_gold_percentage    ?? $profitGoldPct))      / 100;
                $profitPlatinum = ($price * ($profitRecord?->profit_platinum_percentage ?? $profitPlatinumPct)) / 100;
                $profitReseller = ($price * ($profitRecord?->profit_reseller_percentage ?? $profitResellerPct)) / 100;
                $profitGuest    = ($price * ($profitRecord?->profit_guest_percentage    ?? $profitGuestPct))    / 100;

                $sellingPrice         = (int) ceil($price + $profit);
                $sellingPriceGold     = (int) ceil($price + $profitGold);
                $sellingPricePlatinum = (int) ceil($price + $profitPlatinum);
                $sellingPriceReseller = (int) ceil($price + $profitReseller);
                $sellingPriceGuest    = (int) ceil($price + $profitGuest);

                // -------- Cari produk existing --------
                $existing = Product::where('code', (string) $serviceId)
                    ->where('provider', 'gamezone')
                    ->first();

                if ($existing) {
                    if ($updateOnly) {
                        if ($existing->locked_status) {
                            $skipped++;
                            continue;
                        }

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
                        $updated++;
                    } else {
                        $skipped++;
                    }
                } else {
                    if (!$updateOnly) {
                        Product::create([
                            'code'                    => (string) $serviceId,
                            'title'                   => $nama,
                            'brand'                   => $brand,
                            'type'                    => 'Umum',
                            'category'                => null,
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
                            'provider'                => 'gamezone',
                            'status'                  => $status,
                            'locked_status'           => 0,
                        ]);
                        $created++;
                    }
                }
            }

            Log::info("Gamezone sync: total={$total}, created={$created}, updated={$updated}, skipped={$skipped}");

            return response()->json([
                'status'  => true,
                'message' => "Gamezone sync selesai. Total API: {$total} | Created: {$created} | Updated: {$updated} | Skipped: {$skipped}",
            ]);
        } catch (\Throwable $e) {
            Log::error('[GAMEZONE] Sync Error: ' . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Gagal sinkronisasi produk dari GamezoneShop.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    // =========================================================
    //  📋 GET KATEGORI (brand) yang tersedia
    // =========================================================

    public function getAvailableKategori()
    {
        $settings = Setting::all()->pluck('value', 'key')->toArray();
        $apiKey   = $settings['gamezone.apikey'] ?? null;

        if (!$apiKey) {
            return response()->json([
                'status'  => false,
                'message' => 'API Key GamezoneShop belum diatur.',
            ], 422);
        }

        try {
            $services = $this->getServices($apiKey);

            $kategori = collect($services)
                ->pluck('kategori')
                ->filter(fn($k) => filled($k))
                ->unique()
                ->sort()
                ->values();

            return response()->json([
                'status'   => true,
                'kategori' => $kategori,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Gagal mengambil daftar kategori Gamezone.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
}
