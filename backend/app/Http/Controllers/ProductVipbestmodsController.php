<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\Product;
use App\Models\Setting;
use App\Services\VipBestmodsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ProductVipbestmodsController extends Controller
{
    /**
     * Petakan product_name VipBestMods → brand game yang ada di toko.
     * Bila tidak ada, kembalikan null (pakai brand fallback dari nama produk).
     */
    private function resolveBrand(string $productName): ?string
    {
        $map = [
            'FLUORITE IOS FF'       => 'FLUORITE',
            'FLUORITE 8 BALL'       => 'FLUORITE',
            'DRIP CLIENT APKMOD'    => 'DRIP',
            'DRIP CLIENT ROOT'      => 'DRIP',
            'DRIP PROXY'            => 'DRIP',
            'DRIP WIRE ANDROID + IOS' => 'DRIP',
            'PRIME HOOK APKMOD'     => 'PRIME HOOK',
            'BR MODS ROOT'          => 'BRAPK',
            'BR MODS SLIENT PC'     => 'BRAPK',
            'BR MODS APKMOD'        => 'BRAPK',
            'DELTA PROXY IOS'       => 'DELTAPROXY',
            'SLIENT CHEATS PROXY'   => 'SC',
            'VELORA EXTERNAL IOS'   => 'VELORA',
            'VIN PROXY IOS'         => null,
        ];

        $name = trim($productName);

        if (array_key_exists($name, $map)) {
            $brand = $map[$name];
            if ($brand && Game::where('brand', $brand)->exists()) {
                return $brand;
            }
        }

        return null;
    }

    public function fetchProduct(Request $request)
    {
        $mode = $request->input('mode') === 'create' ? 'create' : 'update';

        try {
            $settings = Setting::pluck('value', 'key');

            if (empty($settings['vipbestmods.api_key'] ?? null) || empty($settings['vipbestmods.secret_key'] ?? null)) {
                return response()->json([
                    'status'  => false,
                    'message' => 'API Key / Secret VipBestMods belum diatur di Settings.',
                ], 422);
            }

            $service  = app(VipBestmodsService::class);
            $products = $service->getProducts();

            if (empty($products)) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Gagal mengambil produk VipBestMods (cek kredensial/rate limit).',
                ], 502);
            }

            $profit         = (float) ($settings['vipbestmods.profit'] ?? 0);
            $profitGold     = (float) ($settings['vipbestmods.profit_gold'] ?? 0);
            $profitPlatinum = (float) ($settings['vipbestmods.profit_platinum'] ?? 0);
            $profitReseller = (float) ($settings['vipbestmods.profit_reseller'] ?? 0);
            $profitGuest    = (float) ($settings['vipbestmods.profit_guest'] ?? 0);

            $created = 0;
            $updated = 0;
            $skipped = 0;

            foreach ($products as $item) {
                $itemId = (int) ($item['id'] ?? 0);
                if ($itemId <= 0) {
                    $skipped++;
                    continue;
                }

                // Hanya varian aktif
                if (($item['status'] ?? 'active') !== 'active') {
                    $skipped++;
                    continue;
                }

                $price   = (int) ($item['price'] ?? 0);
                $name    = trim((string) ($item['item_name'] ?? ('Item ' . $itemId)));
                $productName = trim((string) ($item['product_name'] ?? ''));

                if ($price <= 0) {
                    $skipped++;
                    continue;
                }

                $brand    = $this->resolveBrand($productName) ?? strtoupper(preg_replace('/[^A-Za-z0-9]+/', '', $productName) ?: 'OTHER');
                $game     = Game::where('brand', $brand)->first();
                $category = $game?->category_id ?? 'Umum';

                $sellDefault  = (int) ceil($price + ($price * $profit / 100));
                $sellGold     = (int) ceil($price + ($price * $profitGold / 100));
                $sellPlatinum = (int) ceil($price + ($price * $profitPlatinum / 100));
                $sellReseller = (int) ceil($price + ($price * $profitReseller / 100));
                $sellGuest    = (int) ceil($price + ($price * $profitGuest / 100));

                $code = 'VBM-' . $itemId;

                $existing = Product::where('code', $code)
                    ->where('provider', 'vipbestmods')
                    ->first();

                if ($existing) {
                    // Hormati kunci manual
                    if ($existing->locked_status) {
                        $skipped++;
                        continue;
                    }

                    $existing->update([
                        'title'                  => $name,
                        'brand'                  => $brand,
                        'category'               => $category,
                        'seller_price'           => $price,
                        'profit'                 => $profit,
                        'profit_gold'            => $profitGold,
                        'profit_platinum'        => $profitPlatinum,
                        'profit_reseller'        => $profitReseller,
                        'profit_guest'           => $profitGuest,
                        'selling_price'          => $sellDefault,
                        'selling_price_gold'     => $sellGold,
                        'selling_price_platinum' => $sellPlatinum,
                        'selling_price_reseller' => $sellReseller,
                        'selling_price_guest'    => $sellGuest,
                        'entitas_id'             => (string) $itemId,
                    ]);
                    $updated++;
                } else {
                    Product::create([
                        'code'                   => $code,
                        'title'                  => $name,
                        'brand'                  => $brand,
                        'type'                   => 'Umum',
                        'category'               => $category,
                        'seller_price'           => $price,
                        'profit'                 => $profit,
                        'profit_gold'            => $profitGold,
                        'profit_platinum'        => $profitPlatinum,
                        'profit_reseller'        => $profitReseller,
                        'profit_guest'           => $profitGuest,
                        'selling_price'          => $sellDefault,
                        'selling_price_gold'     => $sellGold,
                        'selling_price_platinum' => $sellPlatinum,
                        'selling_price_reseller' => $sellReseller,
                        'selling_price_guest'    => $sellGuest,
                        'description'            => ($productName ? $productName . ' — ' : '') . $name,
                        'type_transaction'       => 'otomatis',
                        'provider'               => 'vipbestmods',
                        'entitas_id'             => (string) $itemId,
                        'status'                 => 1,
                        'locked_status'          => 0,
                    ]);
                    $created++;
                }
            }

            return response()->json([
                'status'  => true,
                'message' => '✅ Sinkronisasi produk VipBestMods selesai.',
                'created' => $created,
                'updated' => $updated,
                'skipped' => $skipped,
            ]);
        } catch (\Throwable $e) {
            Log::error('VipBestMods FetchProduct Error: ' . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Gagal sinkronisasi produk VipBestMods.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
}
