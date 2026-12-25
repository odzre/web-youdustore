<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Voucher;
use App\Models\Product;
use App\Models\Game;
use App\Models\Order;
use App\Models\VoucherLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class VoucherController extends Controller
{
    public function check(Request $request)
    {
        $request->validate([
            'code'         => 'required|string',
            'product_id'   => 'required|integer|exists:products,id',
            'game_slug'    => 'required|string',
            'id_games'     => 'nullable|string',
            'server_games' => 'nullable|string',
        ]);

        // Ambil user dari JwtVoucherMiddleware
        $userData = $request->input('auth_user');

        $user = $userData
            ? (object) $userData
            : null;

        $role = $user->role ?? 'guest';
        $userId = $user->id ?? null;

        $ip     = $request->ip();
        $device = $request->header('User-Agent');
        $idGames = $request->input('id_games');
        $serverGames = $request->input('server_games');

        $voucher = Voucher::with('game')
            ->where('code', $request->code)
            ->where('is_active', true)
            ->first();

        if (!$voucher) {
            return response()->json([
                'success' => false,
                'message' => 'Kode Voucher tidak ditemukan atau nonaktif.',
            ], 404);
        }

        // 🔒 kadaluarsa
        if ($voucher->expires_at && Carbon::now()->gt($voucher->expires_at)) {
            return response()->json([
                'success' => false,
                'message' => 'Kode Voucher sudah kadaluarsa.',
            ], 400);
        }

        // 🔒 usage limit global
        if ($voucher->usage_limit !== null && $voucher->used >= $voucher->usage_limit) {
            return response()->json([
                'success' => false,
                'message' => 'Kode Voucher sudah mencapai batas penggunaan.',
            ], 400);
        }

        // 🔒 daily usage
        if ($voucher->max_daily_usage) {
            $todayUsage = $voucher->logs()
                ->whereDate('created_at', Carbon::today())
                ->count();
            if ($todayUsage >= $voucher->max_daily_usage) {
                return response()->json([
                    'success' => false,
                    'message' => 'Voucher sudah mencapai batas penggunaan harian.',
                ], 400);
            }
        }

        // 🔒 per user ID
        if ($voucher->max_usage_per_id && $userId) {
            $userUsage = $voucher->logs()
                ->where('user_id', $userId)
                ->count();
            if ($userUsage >= $voucher->max_usage_per_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Voucher sudah mencapai batas penggunaan untuk akun ini.',
                ], 400);
            }
        }

        // 🔒 per ID Games + Server
        if ($voucher->max_usage_per_id && $idGames) {
            $query = $voucher->logs()
                ->whereHas('order', function ($q) use ($idGames, $serverGames) {
                    $q->where('id_games', $idGames);
                    if (!empty($serverGames)) {
                        $q->where('server_games', $serverGames);
                    }
                });

            $usageForGame = $query->count();
            if ($usageForGame >= $voucher->max_usage_per_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Voucher sudah pernah digunakan untuk ID Game/Server ini.',
                ], 400);
            }
        }

        // 🔒 per IP
        if ($voucher->max_usage_per_ip) {
            $ipUsage = $voucher->logs()
                ->where('ip', $ip)
                ->count();
            if ($ipUsage >= $voucher->max_usage_per_ip) {
                return response()->json([
                    'success' => false,
                    'message' => 'Voucher sudah mencapai batas penggunaan untuk IP ini.',
                ], 400);
            }
        }

        // 🔒 per device
        if ($voucher->max_usage_per_device) {
            $deviceUsage = $voucher->logs()
                ->where('device', $device)
                ->count();
            if ($deviceUsage >= $voucher->max_usage_per_device) {
                return response()->json([
                    'success' => false,
                    'message' => 'Voucher sudah mencapai batas penggunaan untuk device ini.',
                ], 400);
            }
        }

        // 🔒 role restriction
        $allowedRoles = $voucher->allowed_roles;

        // normalisasi
        $allowedRoles = is_array($allowedRoles)
            ? $allowedRoles
            : json_decode($allowedRoles, true);

        /*
|--------------------------------------------------------------------------
| RULE:
| null / kosong → guest only
| ada isi → harus match role
|--------------------------------------------------------------------------
*/

        if (empty($allowedRoles)) {

            // hanya guest boleh pakai
            if ($role !== 'guest') {
                return response()->json([
                    'success' => false,
                    'message' => 'Voucher hanya berlaku untuk pengguna guest.',
                ], 403);
            }
        } else {

            if (!in_array($role, $allowedRoles, true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Voucher tidak berlaku untuk role anda.',
                ], 403);
            }
        }

        // 🔒 game restriction
        if ($voucher->game_id !== null) {
            $game = Game::where('slug', $request->game_slug)->first();
            if (!$game || $voucher->game_id != $game->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kode Voucher tidak berlaku untuk game ini.',
                ], 400);
            }
        }

        // ✅ ambil produk
        $product = Product::find($request->product_id);
        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Produk tidak valid.',
            ], 404);
        }

        if ($product->promo_price !== null) {
            return response()->json([
                'success' => false,
                'message' => 'Produk promo / flash sale tidak bisa digabung dengan voucher.',
            ], 400);
        }

        // harga sesuai role
        switch ($role) {
            case 'seller':
                $price = $product->selling_price_seller ?? $product->selling_price_reseller ?? $product->selling_price;
                break;
            case 'platinum':
                $price = $product->selling_price_platinum ?? $product->selling_price;
                break;
            case 'gold':
                $price = $product->selling_price_gold ?? $product->selling_price;
                break;
            default:
                $price = $product->selling_price;
                break;
        }

        // kalau ada promo price → override
        $price = $product->promo_price ?? $price;

        // 🔒 min amount
        if ($voucher->min_amount && $price < $voucher->min_amount) {
            return response()->json([
                'success' => false,
                'message' => 'Voucher hanya berlaku untuk pembelian minimal Rp ' . number_format($voucher->min_amount, 0, ',', '.'),
            ], 400);
        }

        // ✅ hitung diskon
        $discount = 0;
        if (in_array($voucher->type, ['percentage', 'percent'])) {
            $discount = floor(($voucher->amount / 100) * $price);
        } elseif ($voucher->type === 'fixed') {
            $discount = $voucher->amount;
        }

        // batasi dengan max_discount
        if ($voucher->max_discount && $discount > $voucher->max_discount) {
            $discount = $voucher->max_discount;
        }

        $finalPrice = $price - $discount;

        // minimal harga setelah diskon
        if ($finalPrice < 1000) {
            return response()->json([
                'success' => false,
                'message' => 'Harga setelah diskon tidak boleh kurang dari Rp 1.000.',
            ], 400);
        }

        // ✅ respons
        return response()->json([
            'success'       => true,
            'message'       => 'Voucher valid!',
            'voucher_id'    => $voucher->id,
            'discount'      => (int) $discount,
            'product_price' => (int) $price,
            'final_price'   => (int) $finalPrice,
            'note'          => $voucher->note ?? null,
            'expires_at'    => $voucher->expires_at,
            'role'          => $role,
            'id_games'      => $idGames,
            'server_games'  => $serverGames,
            'game'          => $voucher->game ? [
                'id'    => $voucher->game->id,
                'title' => $voucher->game->title,
                'slug'  => $voucher->game->slug,
            ] : null,
        ]);
    }

    /**
     * List voucher aktif
     */
    public function list(Request $request)
    {
        $userData = $request->input('auth_user');

        $user = $userData
            ? (object) $userData
            : null;

        $role = $user->role ?? 'guest';

        $query = Voucher::with('game')
            ->where('is_active', true)
            ->where('is_public', true)
            ->where(function ($q) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            });

        if ($request->has('game_id')) {
            $query->where('game_id', $request->game_id);
        }

        $vouchers = $query->get()->filter(function ($voucher) use ($role) {

            if (empty($voucher->allowed_roles)) {
                return true;
            }

            $allowed = is_array($voucher->allowed_roles)
                ? $voucher->allowed_roles
                : json_decode($voucher->allowed_roles, true);

            return in_array($role, $allowed ?? []);
        });

        return response()->json([
            'success'  => true,
            'vouchers' => $vouchers->values()->map(function ($voucher) {
                return [
                    'id'            => $voucher->id,
                    'code'          => $voucher->code,
                    'type'          => $voucher->type,
                    'amount'        => $voucher->amount,
                    'max_discount'  => $voucher->max_discount,
                    'min_amount'    => $voucher->min_amount,
                    'expires_at'    => $voucher->expires_at,
                    'note'          => $voucher->note,
                    'allowed_roles' => $voucher->allowed_roles,
                    'game_id'       => $voucher->game_id,
                    'game'          => $voucher->game ? [
                        'id'    => $voucher->game->id,
                        'title' => $voucher->game->title,
                        'slug'  => $voucher->game->slug,
                        'brand' => $voucher->game->brand,
                    ] : null,
                ];
            }),
        ]);
    }

    /**
     * Tandai voucher sebagai dipakai saat order sukses PAID
     */
    public static function markAsUsed(Order $order, Request $request): void
    {
        try {
            // 🔒 guard ketat
            if (
                empty($order->voucher_id)
                || empty($order->discount_voucher)
                || $order->discount_voucher <= 0
            ) {
                return;
            }

            $voucher = Voucher::find($order->voucher_id);

            if (!$voucher) {
                Log::warning("[Voucher] Voucher tidak ditemukan untuk order {$order->order_id}");
                return;
            }

            $voucher->increment('used');

            VoucherLog::create([
                'voucher_id' => $voucher->id,
                'user_id'    => $order->user_id,
                'order_id'   => $order->id,
                'discount'   => $order->discount_voucher,
                'ip'         => $request->ip(),
                'device'     => $request->header('User-Agent'),
            ]);

            Log::info("[Voucher] Voucher {$voucher->code} dipakai untuk order {$order->order_id}");
        } catch (\Throwable $e) {
            Log::error("[Voucher] Gagal markAsUsed", [
                'order_id' => $order->id ?? null,
                'error'    => $e->getMessage(),
            ]);
        }
    }
}
