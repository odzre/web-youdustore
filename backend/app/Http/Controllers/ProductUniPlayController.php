<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Setting;
use App\Services\UniPlayService;
use Illuminate\Http\Request;

class ProductUniPlayController extends Controller
{
    /**
     * Create / Update produk UniPlay
     *
     * GET /uniplay/fetch?type=dtu|voucher|all
     * optional:
     * - update_only=1
     * - entitas_ids[]=...
     * - entitas_names[]=Mobile Legends Global ...
     */
    public function fetchProduct(Request $request)
    {
        ini_set('max_execution_time', 300);
        set_time_limit(300);

        $type       = $request->query('type', 'dtu');
        $updateOnly = $request->boolean('update_only', false);

        // ✅ filter by ID (optional)
        $entitasIds = $request->query('entitas_ids', []);
        if (!is_array($entitasIds)) $entitasIds = [$entitasIds];
        $entitasIds = array_values(array_filter(array_map('strval', $entitasIds)));

        // ✅ filter by NAME (recommended)
        $entitasNames = $request->query('entitas_names', []);
        if (!is_array($entitasNames)) $entitasNames = [$entitasNames];
        $entitasNames = array_values(array_filter(array_map('strval', $entitasNames)));

        if (!in_array($type, ['all', 'dtu', 'voucher'], true)) {
            return response()->json([
                'status'  => false,
                'message' => 'type tidak valid. gunakan: all | dtu | voucher',
            ], 422);
        }

        $settings = Setting::pluck('value', 'key');
        $service  = new UniPlayService();

        $countCreated = 0;
        $countUpdated = 0;

        // default profit setting UniPlay
        $profitDefault  = (float) ($settings['uniplay.profit'] ?? 0);
        $profitGold     = (float) ($settings['uniplay.profit_gold'] ?? 0);
        $profitPlatinum = (float) ($settings['uniplay.profit_platinum'] ?? 0);
        $profitReseller = (float) ($settings['uniplay.profit_reseller'] ?? 0);
        $profitGuest    = (float) ($settings['uniplay.profit_guest'] ?? 0);

        $categoryValue = 'Top Up';

        try {
            $sources = [];

            if ($type === 'all' || $type === 'dtu') {
                $sources[] = ['kind' => 'dtu'];
            }

            if ($type === 'all' || $type === 'voucher') {
                $sources[] = ['kind' => 'voucher'];
            }

            foreach ($sources as $source) {

                $list = $source['kind'] === 'dtu'
                    ? $service->inquiryDtu()
                    : $service->inquiryVoucher();

                if (empty($list) || !is_array($list)) {
                    continue;
                }

                // ✅ filter by entitas_names (recommended)
                if (!empty($entitasNames)) {
                    $list = collect($list)
                        ->filter(fn($e) => in_array((string) ($e['name'] ?? ''), $entitasNames, true))
                        ->values()
                        ->toArray();
                }

                foreach ($list as $entitas) {

                    $entitasId = trim((string) ($entitas['id'] ?? ''));
                    $gameName  = trim((string) ($entitas['name'] ?? ''));

                    if (!$entitasId || !$gameName) {
                        continue;
                    }

                    // ✅ filter by entitas_ids (optional)
                    if (!empty($entitasIds) && !in_array($entitasId, $entitasIds, true)) {
                        continue;
                    }

                    $denoms = $entitas['denom'] ?? [];
                    if (empty($denoms) || !is_array($denoms)) {
                        continue;
                    }

                    foreach ($denoms as $d) {

                        $denomId  = trim((string) ($d['id'] ?? ''));
                        $package  = trim((string) ($d['package'] ?? ''));
                        $priceRaw = $d['price'] ?? 0;

                        $priceBase = (float) $priceRaw;

                        if (!$denomId || !$package || $priceBase <= 0) {
                            continue;
                        }

                        // ✅ hitung harga jual
                        $sellDefault  = ceil($priceBase + ($priceBase * $profitDefault / 100));
                        $sellGold     = ceil($priceBase + ($priceBase * $profitGold / 100));
                        $sellPlatinum = ceil($priceBase + ($priceBase * $profitPlatinum / 100));
                        $sellReseller = ceil($priceBase + ($priceBase * $profitReseller / 100));
                        $sellGuest    = ceil($priceBase + ($priceBase * $profitGuest / 100));

                        // ✅ mapping wajib untuk transaksi UniPlay
                        // Format: UNIPLAY:ENTITAS_ID:DENOM_ID
                        $codeProduct = "UNIPLAY:{$entitasId}:{$denomId}";

                        $existing = Product::where('code', $denomId)
                            ->where('provider', 'uniplay')
                            ->first();

                        // ==========================
                        // UPDATE
                        // ==========================
                        if ($existing) {

                            // ✅ kalau update_only=1, update pricing saja (tapi mapping UniPlay tetap dibetulin)
                            if ($updateOnly) {
                                $existing->update([
                                    'code_product'            => $codeProduct,

                                    'seller_price'           => $priceBase,
                                    'profit'                 => $profitDefault,
                                    'profit_gold'            => $profitGold,
                                    'profit_platinum'        => $profitPlatinum,
                                    'profit_reseller'        => $profitReseller,
                                    'profit_guest'           => $profitGuest,
                                    'selling_price'          => $sellDefault,
                                    'selling_price_gold'     => $sellGold,
                                    'selling_price_platinum' => $sellPlatinum,
                                    'selling_price_reseller' => $sellReseller,
                                    'selling_price_guest'    => $sellGuest,

                                    'brand'                  => $gameName,
                                    'title'                  => $package,
                                    'entitas_id'             => $entitasId,
                                    'category'               => $categoryValue,
                                ]);

                                $countUpdated++;
                            } else {
                                // ✅ walaupun updateOnly = false, tetap update mapping minimal
                                $existing->update([
                                    'code_product' => $codeProduct,
                                    'entitas_id'   => $entitasId,
                                ]);
                                $countUpdated++;
                            }

                            continue;
                        }

                        // ==========================
                        // CREATE
                        // ==========================
                        if (!$updateOnly) {

                            Product::create([
                                'code'                   => $denomId,
                                'code_product'           => $codeProduct,
                                'entitas_id'             => $entitasId,
                                'title'                  => $package,
                                'brand'                  => $gameName,

                                'type'                   => 'Umum',
                                'category'               => $categoryValue,
                                'type_transaction'       => 'otomatis',

                                'seller_price'           => $priceBase,

                                'profit'                 => $profitDefault,
                                'profit_gold'            => $profitGold,
                                'profit_platinum'        => $profitPlatinum,
                                'profit_reseller'        => $profitReseller,
                                'profit_guest'           => $profitGuest,

                                'selling_price'          => $sellDefault,
                                'selling_price_gold'     => $sellGold,
                                'selling_price_platinum' => $sellPlatinum,
                                'selling_price_reseller' => $sellReseller,
                                'selling_price_guest'    => $sellGuest,

                                'description'            => null,
                                'provider'               => 'uniplay',
                                'status'                 => 1,
                                'locked_status'          => 0,
                            ]);

                            $countCreated++;
                        }
                    }
                }
            }

            return response()->json([
                'status'  => true,
                'message' => "✅ Sinkronisasi produk UniPlay selesai.",
                'created' => $countCreated,
                'updated' => $countUpdated,
            ]);
        } catch (\Throwable $e) {

            return response()->json([
                'status'  => false,
                'message' => 'Gagal sinkronisasi produk UniPlay.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /uniplay/dtu/list
     * Return dropdown entitas DTU
     */
    public function getDtuEntitas()
    {
        try {
            $svc  = new \App\Services\UniPlayService();
            $list = $svc->inquiryDtu();

            $dropdown = collect($list)->mapWithKeys(function ($item) {
                $id   = (string) ($item['id'] ?? '');
                $name = (string) ($item['name'] ?? '');

                if (!$id || !$name) return [];

                return [$id => $name];
            })->toArray();

            return response()->json([
                'status' => true,
                'data'   => $dropdown,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /uniplay/voucher/list
     * Return dropdown entitas Voucher
     */
    public function getVoucherEntitas()
    {
        try {
            $svc  = new \App\Services\UniPlayService();
            $list = $svc->inquiryVoucher();

            $dropdown = collect($list)->mapWithKeys(function ($item) {
                $id   = (string) ($item['id'] ?? '');
                $name = (string) ($item['name'] ?? '');

                if (!$id || !$name) return [];

                return [$id => $name];
            })->toArray();

            return response()->json([
                'status' => true,
                'data'   => $dropdown,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
