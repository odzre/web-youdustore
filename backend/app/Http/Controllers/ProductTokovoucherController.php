<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\Product;
use App\Models\Profit;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ProductTokovoucherController extends Controller
{
    private string $baseUrl = 'https://api.tokovoucher.net';
    private string $memberCode;
    private string $signature;

    public function __construct()
    {
        $settings = Setting::pluck('value', 'key');
        $this->memberCode = $settings['tokovoucher.member_code'] ?? '';
        $this->signature  = $settings['tokovoucher.signature_default'] ?? '';
    }

    /**
     * 🔹 1. Ambil daftar kategori produk
     */
    public function getCategories()
    {
        try {
            $res = Http::get("{$this->baseUrl}/member/produk/category/list", [
                'member_code' => $this->memberCode,
                'signature'   => $this->signature,
            ]);

            return response()->json($res->json());
        } catch (\Throwable $e) {
            Log::error("Tokovoucher getCategories error: {$e->getMessage()}");
            return response()->json(['status' => false, 'message' => 'Gagal ambil kategori.'], 500);
        }
    }

    /**
     * 🔹 2. Ambil daftar operator berdasarkan kategori
     */
    public function getOperators(Request $request)
    {
        $categoryId = $request->input('category_id');

        if (!$categoryId) {
            return response()->json(['status' => false, 'message' => 'category_id wajib diisi.'], 422);
        }

        try {
            $res = Http::get("{$this->baseUrl}/member/produk/operator/list", [
                'member_code' => $this->memberCode,
                'signature'   => $this->signature,
                'id'          => $categoryId,
            ]);

            return response()->json($res->json());
        } catch (\Throwable $e) {
            Log::error("Tokovoucher getOperators error: {$e->getMessage()}");
            return response()->json(['status' => false, 'message' => 'Gagal ambil operator.'], 500);
        }
    }

    /**
     * 🔹 3. Ambil daftar jenis berdasarkan operator
     */
    public function getJenis(Request $request)
    {
        $operatorId = $request->input('operator_id');

        if (!$operatorId) {
            return response()->json(['status' => false, 'message' => 'operator_id wajib diisi.'], 422);
        }

        try {
            $res = Http::get("{$this->baseUrl}/member/produk/jenis/list", [
                'member_code' => $this->memberCode,
                'signature'   => $this->signature,
                'id'          => $operatorId,
            ]);

            return response()->json($res->json());
        } catch (\Throwable $e) {
            Log::error("Tokovoucher getJenis error: {$e->getMessage()}");
            return response()->json(['status' => false, 'message' => 'Gagal ambil jenis produk.'], 500);
        }
    }

    /**
     * 🔹 4. Sinkronisasi produk berdasarkan operator + jenis
     */
    public function fetchProduct(Request $request)
    {
        try {
            $jenisId    = $request->input('jenis_id') ?? $request->query('jenis_id');
            $operatorId = $request->input('operator_id') ?? null;

            if (!$jenisId) {
                return response()->json([
                    'status'  => false,
                    'message' => 'jenis_id wajib diisi.'
                ], 422);
            }

            // ✅ Ambil nama jenis (brand sebenarnya)
            $brand = '-';
            if ($operatorId) {
                $resJenis = Http::get("{$this->baseUrl}/member/produk/jenis/list", [
                    'member_code' => $this->memberCode,
                    'signature'   => $this->signature,
                    'id'          => $operatorId,
                ]);

                $jsonJenis = $resJenis->json();
                if (($jsonJenis['status'] ?? 0) == 1 && isset($jsonJenis['data'])) {
                    $dataJenis = collect($jsonJenis['data'])->firstWhere('id', (int)$jenisId);
                    if ($dataJenis) {
                        // 🔹 Gunakan nama jenis sebagai brand (bukan operator_nama)
                        $brand = $dataJenis['nama'] ?? ($dataJenis['operator_nama'] ?? '-');
                    }
                }
            }

            // 🔗 Ambil daftar produk dari Tokovoucher
            $res = Http::get("{$this->baseUrl}/member/produk/list", [
                'member_code' => $this->memberCode,
                'signature'   => $this->signature,
                'id_jenis'    => $jenisId,
            ]);

            $json = $res->json();
            if (($json['status'] ?? 0) != 1 || empty($json['data'])) {
                return response()->json([
                    'status'  => false,
                    'message' => $json['error_msg'] ?? 'Produk tidak ditemukan di Tokovoucher.'
                ], 404);
            }

            $settings = Setting::pluck('value', 'key');
            $countCreated = 0;
            $countUpdated = 0;

            foreach ($json['data'] as $item) {
                $code  = $item['code'] ?? null;
                $title = $item['nama_produk'] ?? null;
                $category = $item['category_name'] ?? 'Top Up';
                $price = (float)($item['price'] ?? 0);
                $status = ($item['status'] ?? 1) ? 1 : 0;
                $desc = $item['deskripsi'] ?? '-';

                if (!$code || !$title || $price <= 0) continue;

                // Ambil profit bawaan atau per game
                $game = Game::where('brand', $brand)->first();
                $profitRecord = $game ? Profit::where('game_id', $game->id)->first() : null;

                $profit         = (float)($profitRecord?->profit_percentage ?? $settings['tokovoucher.profit'] ?? 0);
                $profitGold     = (float)($profitRecord?->profit_gold_percentage ?? $settings['tokovoucher.profit_gold'] ?? 0);
                $profitPlatinum = (float)($profitRecord?->profit_platinum_percentage ?? $settings['tokovoucher.profit_platinum'] ?? 0);
                $profitReseller = (float)($profitRecord?->profit_reseller_percentage ?? $settings['tokovoucher.profit_reseller'] ?? 0);
                $profitGuest    = (float)($profitRecord?->profit_guest_percentage ?? $settings['tokovoucher.profit_guest'] ?? 0);

                $sellDefault  = ceil($price + ($price * $profit / 100));
                $sellGold     = ceil($price + ($price * $profitGold / 100));
                $sellPlatinum = ceil($price + ($price * $profitPlatinum / 100));
                $sellReseller = ceil($price + ($price * $profitReseller / 100));
                $sellGuest    = ceil($price + ($price * $profitGuest / 100));

                $existing = Product::where('code', $code)
                    ->where('provider', 'tokovoucher')
                    ->first();

                if ($existing) {
                    $existing->update([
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
                        'status'                 => (($status == 1) ? $existing->status : 0),
                        'description'            => $desc,
                    ]);
                    $countUpdated++;
                } else {
                    Product::create([
                        'code'                   => $code,
                        'title'                  => $title,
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
                        'description'            => $desc,
                        'type_transaction'       => 'otomatis',
                        'provider'               => 'tokovoucher',
                        'status'                 => $status,
                        'locked_status'          => 0,
                    ]);
                    $countCreated++;
                }
            }

            return response()->json([
                'status'  => true,
                'message' => "✅ Sinkronisasi produk Tokovoucher selesai.",
                'created' => $countCreated,
                'updated' => $countUpdated,
            ]);
        } catch (\Throwable $e) {
            Log::error('Tokovoucher FetchProduct Error: ' . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'Gagal sinkronisasi produk Tokovoucher.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
}
