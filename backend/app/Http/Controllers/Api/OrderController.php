<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Order;
use App\Models\Game;
use App\Models\Product;
use App\Models\Setting;
use App\Models\ProductPromotion;
use App\Models\GameConfiguration;
use App\Models\GameAccount;
use App\Models\PaymentMethod;
use App\Models\SaldoLog;
use App\Models\Voucher;
use App\Models\VoucherLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Auth;
use App\Jobs\SendOrderEmail;
use App\Events\RealtimeTransaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use App\Services\MoogoldService;
use App\Services\DigiflazzService;
use App\Services\VipResellerService;
use App\Services\AccountService;
use App\Services\TripayService;
use App\Services\TokopayService;
use App\Services\PaydisiniService;
use App\Services\DuitkuService;
use App\Services\IpaymuService;
use App\Services\PayManualService;
use App\Services\YigamesService;
use App\Services\BostGameService;
use App\Services\ExcellStoreService;
use App\Services\TokovoucherService;
use App\Services\UniPlayService;
use App\Services\SaldoPaymentService;
use App\Services\NvdstoreService;
use App\Http\Controllers\Api\VoucherController;
use App\Services\TokofransService;
use App\Services\StockService;
use App\Services\NotificationService;
use App\Services\GamezoneService;
use App\Services\OdzreService;
use App\Services\MytopupkuService;
use App\Services\PayinService;
use App\Services\GenspayService;
use App\Services\OdzrePayService;


class OrderController extends Controller
{

    protected $duitkuMerchant;
    protected $duitkuApiKey;
    protected $fonnteToken;

    public function __construct()
    {
        $settings = Setting::all()->pluck('value', 'key');


        $this->duitkuMerchant = $settings['duitku.merchant'] ?? null;
        $this->duitkuApiKey = $settings['duitku.apikey'] ?? null;
        $this->fonnteToken = $settings['fonnte.token'] ?? null;
    }



    public function index($slug)
    {
        try {
            $game = Game::where('slug', $slug)
                ->where('status', 1)
                ->firstOrFail();

            $products = Product::with(['logo', 'categoryRelation'])
                ->where(function ($query) use ($game) {
                    $brands  = $game->brands ?? [];
                    $vendors = $game->vendors ?? [];
                    $types   = $game->types ?? [];

                    if (!empty($brands)) {
                        // ✅ Pakai mapping baru (multi-brand)
                        $query->whereIn('brand', $brands);

                        // Filter berdasarkan vendor/provider jika diisi
                        if (!empty($vendors)) {
                            $query->whereIn('provider', $vendors);
                        }

                        // Filter berdasarkan type (khusus Digiflazz) jika diisi
                        if (!empty($types)) {
                            $query->where(function ($q) use ($types, $vendors) {
                                // Type hanya berlaku untuk Digiflazz
                                $q->where(function ($sub) use ($types) {
                                    $sub->whereRaw('LOWER(provider) = ?', ['digiflazz'])
                                        ->whereIn('type', $types);
                                });
                                // Provider lain tetap tampil semua
                                $q->orWhereRaw('LOWER(provider) != ?', ['digiflazz']);
                            });
                        }
                    } else {
                        // ⬅️ Fallback: pakai brand lama (single)
                        $query->where('brand', $game->brand);
                    }
                })
                ->whereIn('status', [0, 1])
                ->orderBy('selling_price', 'asc')
                ->get()
                ->map(function ($product) {
                    $now = now();

                    // ambil promo aktif pada waktu sekarang
                    $promo = \App\Models\ProductPromotion::where('product_id', $product->id)
                        ->where('is_active', true)
                        ->where('start_at', '<=', $now)
                        ->where('end_at', '>=', $now)
                        ->first();

                    // tentukan status promo & stok
                    $hasPromo     = $promo !== null;
                    $hasStock     = $hasPromo && ($promo->stock === null || $promo->stock_usage < $promo->stock);
                    $isPromoTime  = $hasPromo && $promo->is_time_active ?? true; // fallback true jika kolom tidak ada
                    $isPromoActive = $hasPromo && $isPromoTime && $hasStock;
                    $isStockEmpty  = $hasPromo && !$hasStock;

                    // harga promo hanya berlaku jika aktif dan stok masih ada
                    $promoPrice = $isPromoActive ? $promo->promo_price : null;

                    // ✅ Cek stok untuk produk stock provider (voucher/apps_premium)
                    $isStockProvider = strtolower($product->provider ?? '') === 'stock';
                    $stockAvailable = null;
                    if ($isStockProvider) {
                        $stockAvailable = $product->availableStocks()->count();
                    }

                    return [
                        'id' => $product->id,
                        'code' => $product->code,
                        'currency' => $product->currency ?? 'IDR',
                        'images' => $product->images ? asset('storage/' . $product->images) : null,
                        'title' => $product->title,
                        'brand' => $product->brand,
                        'logo' => $product->logo ? asset('storage/' . $product->logo->image) : null,
                        'type' => $product->type,
                        'entitas_id' => $product->entitas_id,
                        'type_transaction' => $product->type_transaction,
                        'provider' => $product->provider,
                        'category' => $product->categoryRelation ? [
                            'id' => $product->categoryRelation->id,
                            'title' => $product->categoryRelation->title,
                            'logo' => $product->categoryRelation->logo
                                ? asset('storage/' . $product->categoryRelation->logo)
                                : null,
                            'game' => $product->categoryRelation->game,
                            'sort' => $product->categoryRelation->sort ?? 0,
                        ] : null,
                        'selling_price' => $product->selling_price,
                        'selling_price_gold' => $product->selling_price_gold,
                        'selling_price_platinum' => $product->selling_price_platinum,
                        'selling_price_reseller' => $product->selling_price_reseller,
                        'selling_price_guest' => $product->selling_price_guest,
                        'selling_price_seller' => $product->selling_price_seller ?? $product->selling_price_reseller,

                        // ✅ logika promo final
                        'promo_price'    => $promoPrice,
                        'is_promo'       => $isPromoActive,
                        'is_out_of_stock' => $isStockEmpty,
                        'stock'          => $promo?->stock,
                        'stock_usage'    => $promo?->stock_usage,

                        // ✅ stok untuk produk stock provider
                        'stock_available' => $stockAvailable,

                        // tambahan info
                        'description' => $product->description,
                        'status'      => $product->status,
                    ];
                });



            $gameConfiguration = GameConfiguration::where('game_name', $game->title)->first();
            $paymentMethod = PaymentMethod::publicList();


            // ✅ Jangan tambahkan 'storage/' ke URL yang sudah lengkap (http/https)
            foreach ($paymentMethod as $payment) {
                if (empty($payment->images)) {
                    $payment->images = null;
                    continue;
                }

                if (str_starts_with($payment->images, 'http')) {
                    // Sudah URL penuh (contoh dari Duitku) — biarkan apa adanya
                    $payment->images = $payment->images;
                } else {
                    // Path lokal hasil upload — tambahkan prefix storage
                    $payment->images = asset("storage/{$payment->images}");
                }
            }


            return response()->json([
                'success' => true,
                'game' => [
                    'id' => $game->id,
                    'title' => $game->title,
                    'slug' => $game->slug,
                    'brand' => $game->brand,
                    'developers' => $game->developers,
                    'image' => $game->image ? asset('storage/' . $game->image) : null,
                    'banner' => $game->banner ? asset('storage/' . $game->banner) : null,
                    'logo' => $game->logo ? asset('storage/' . $game->logo) : null,
                    'character' => $game->character ? asset('storage/' . $game->character) : null,
                    'description' => $game->description,
                    'populer' => $game->populer,
                    'status' => $game->status,
                    'allow_multi_quantity' => $game->allow_multi_quantity ?? true,

                ],
                'products' => $products,
                'gameConfiguration' => $gameConfiguration,
                'paymentMethod' => $paymentMethod
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Game not found',
                'error' => $e->getMessage(),
            ], 404);
        }
    }

    public function store(Request $request)
    {
        try {
            $authUser = Auth::user() ?? $request->user();
            if ($authUser && strcasecmp((string) $authUser->status, 'Active') !== 0) {
                return response()->json([
                    'success'        => false,
                    'code'           => 'ACCOUNT_SUSPENDED',
                    'account_status' => $authUser->status,
                    'message'        => 'Akun Anda sedang disuspend. Saldo dan transaksi tidak dapat digunakan. Hubungi admin.',
                ], 403);
            }

            $gameConfig = GameConfiguration::where('game_name', $request->game)->first();

            $rules = [
                'game'              => 'required|string',
                'product_id'        => 'required|integer|exists:products,id',
                'payment_method_id' => [
                    'required',
                    function ($attribute, $value, $fail) {
                        if (!is_numeric($value) && $value !== 'saldo') {
                            $fail('Metode pembayaran tidak valid.');
                        }
                    }
                ],
                'email'        => 'nullable|email',
                'whatsapp'     => 'required|string',
                'nickname'     => 'nullable|string',
                'voucher_code' => 'nullable|string',
            ];

            if ($gameConfig) {

                $rules['id'] = in_array('id', $gameConfig->required_inputs ?? [])
                    ? 'required|string'
                    : 'nullable|string';

                $rules['server'] = in_array('server', $gameConfig->required_inputs ?? [])
                    ? 'required|string'
                    : 'nullable|string';


                foreach ($gameConfig->input_fields ?? [] as $field) {
                    $name = $field['name'] ?? null;

                    if (!$name) {
                        continue;
                    }

                    $rules[$name] = str_contains($field['type'] ?? '', 'email')
                        ? 'nullable|email'
                        : 'nullable|string';
                }
            }


            $request->validate($rules);

            // --- Basic setup
            $userId = Auth::check() ? Auth::id() : null;
            $user   = Auth::user();
            $role   = $user?->role ?? 'guest';

            $id_game        = $request->input('id');
            $server_game    = $request->input('server');

            $blockedAccounts = [
                ['id' => '101106838', 'server' => '2518'],
            ];

            foreach ($blockedAccounts as $blocked) {
                if ($id_game == $blocked['id'] && $server_game == $blocked['server']) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Akun ini diblokir dari transaksi. AMPUN BANG CUMA USAHA KECIL'
                    ], 403);
                }
            }
            $game_slug      = $request->input('game');
            $product_id     = $request->input('product_id');
            $payment_method_id = $request->input('payment_method_id');
            $email          = $request->input('email') ?? $user?->email;
            $whatsapp       = $request->input('whatsapp');
            $nickname       = $request->input('nickname');
            $voucherCode = $request->input('voucher_code');
            $voucherCode = $request->filled('voucher_code')
                ? trim($request->voucher_code)
                : null;

            $discountVoucher = 0;
            $voucher        = null;

            $quantity = (int) $request->input('quantity', 1);
            if ($quantity < 1) {
                $quantity = 1;
            }



            $frontendTotal     = (float) $request->input('total_price', 0);
            $useFrontendPricing = $frontendTotal > 0;

            $game    = Game::where('slug', $game_slug)->firstOrFail();
            $product = Product::findOrFail($product_id);

            if ((int) $product->status !== 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'Produk ini sedang tidak tersedia (nonaktif).',
                ], 400);
            }

            if (!$game->allow_multi_quantity && $quantity > 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'Game ini hanya mendukung Jumlah Pembelian 1x per transaksi.'
                ], 400);
            }


            $customInputs = [];


            if ($request->has('order_inputs')) {
                $orderInputs = $request->input('order_inputs');


                if (is_array($orderInputs) && isset($orderInputs['order_inputs'])) {
                    $orderInputs = $orderInputs['order_inputs'];
                }

                if (is_array($orderInputs)) {
                    foreach ($orderInputs as $key => $value) {
                        $cleanKey = trim($key);
                        $cleanValue = is_string($value) ? trim($value) : $value;


                        if (in_array(strtolower($cleanKey), ['id', 'server']) && empty($cleanValue)) {
                            continue;
                        }


                        if ($cleanValue === null || $cleanValue === '') continue;

                        if (!array_key_exists($cleanKey, $customInputs)) {
                            $customInputs[$cleanKey] = $cleanValue;
                        }
                    }
                }
            }

            $customInputs = !empty($customInputs) ? $customInputs : null;

            $prefix = Setting::where('key', 'general.order_prefix')->value('value') ?? 'NVD';
            $orderId = strtoupper($prefix) . 'TRX' . now()->format('dmyHis') . rand(100, 999);

            // --- Harga dasar sesuai role (seller fallback ke reseller)
            $selling_price = $product->priceForRole($role);
            $profit = $product->profitForRole($role);

            // === LOGIKA PROMO SAMA DENGAN index() ===
            $now = now();
            $promo = ProductPromotion::where('product_id', $product->id)
                ->where('is_active', true)
                ->where('start_at', '<=', $now)
                ->where('end_at', '>=', $now)
                ->first();

            $hasPromo     = $promo !== null;
            $hasStock     = $hasPromo && ($promo->stock === null || $promo->stock_usage < $promo->stock);
            $isPromoTime  = $hasPromo && ($promo->is_time_active ?? true);
            $isPromoActive = $hasPromo && $hasStock && $isPromoTime;

            // harga promo dipakai hanya jika aktif + ada stok
            $promoPrice = $isPromoActive ? $promo->promo_price : null;

            // harga dasar yang dipakai
            $productPrice = $promoPrice ?? $selling_price;

            // discount promo (untuk disimpan ke order)
            $discountPromo = $promoPrice ? ($selling_price - $promoPrice) : 0;

            $final_price  = $productPrice;

            // --- Voucher logic
            if ($voucherCode) {
                $voucher = Voucher::where('code', $voucherCode)
                    ->where('is_active', true)
                    ->where(function ($q) {
                        $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                    })
                    ->lockForUpdate()
                    ->first();

                if (!$voucher) {
                    return response()->json(['message' => 'Kode voucher tidak valid / kadaluarsa.'], 400);
                }

                if ($product->promo_price !== null) {
                    return response()->json(['message' => 'Produk promo / flash sale tidak bisa digabung dengan voucher.'], 400);
                }

                if ($voucher->usage_limit !== null && $voucher->used >= $voucher->usage_limit) {
                    return response()->json(['message' => 'Kode voucher sudah mencapai batas penggunaan.'], 400);
                }

                if ($voucher->min_amount && $productPrice < $voucher->min_amount) {
                    return response()->json(['message' => 'Minimal transaksi Rp ' . number_format($voucher->min_amount, 0, ',', '.')], 400);
                }

                if (!empty($voucher->allowed_roles)) {

                    $allowedRoles = array_map(
                        'strtolower',
                        $voucher->allowed_roles
                    );

                    if (!in_array($role, $allowedRoles, true)) {
                        return response()->json([
                            'message' => 'Voucher tidak berlaku untuk akun kamu.'
                        ], 400);
                    }
                }

                if ($voucher->type === 'fixed') {
                    $discountVoucher = $voucher->amount;
                } elseif (in_array($voucher->type, ['percentage', 'percent'])) {
                    $discountVoucher = floor(($voucher->amount / 100) * $productPrice);
                }

                if ($voucher->max_discount && $discountVoucher > $voucher->max_discount) {
                    $discountVoucher = $voucher->max_discount;
                }

                if ($discountVoucher > $productPrice) {
                    $discountVoucher = $productPrice;
                }

                if (($productPrice - $discountVoucher) < 1000) {
                    return response()->json(['message' => 'Harga setelah diskon tidak boleh < Rp 1.000'], 400);
                }

                $final_price = $productPrice - $discountVoucher;
            }

            $paymentMethod = PaymentMethod::find($payment_method_id);
            $feeFlat = $paymentMethod->fee ?? 0;
            $feePercent = $paymentMethod->fee_percent ?? 0;
            $fee = $feeFlat + floor(($feePercent / 100) * ($productPrice * $quantity));

            // Total akhir setelah diskon voucher + fee
            $final_price = max(0, ($productPrice * $quantity) - $discountVoucher) + $fee;

            // --- Pembayaran saldo
            if ($payment_method_id === 'saldo') {
                if (!$userId) {
                    return response()->json(['message' => 'Anda harus login untuk menggunakan saldo.'], 403);
                }

                $saldoService = new SaldoPaymentService();
                $result = $saldoService->process(
                    $user,
                    $orderId,
                    $game,
                    $product,
                    $final_price,
                    $fee,
                    $discountVoucher,
                    $voucher,
                    $voucherCode,
                    $profit,
                    $id_game,
                    $server_game,
                    $nickname,
                    $email,
                    $whatsapp,
                    $customInputs,
                    $request,
                    $quantity
                );

                if (!$result['success']) {
                    return response()->json(['success' => false, 'message' => $result['message'] ?? 'Transaksi gagal.'], 400);
                }

                $order = $result['order'];

                event(new \App\Events\PaymentStatusUpdated($order));
                event(new \App\Events\BuyStatusUpdated($order));

                // === Jalankan provider jika ada (dispatcher terpusat) ===
                try {
                    app(\App\Services\OrderProviderDispatcher::class)->dispatch($order);
                } catch (\Throwable $e) {
                    Log::error("❌ [DISPATCH] Gagal kirim order: {$e->getMessage()}");
                    $this->handleProviderFailed($order, $e->getMessage());
                }

                // === Notifikasi WA saldo ===

                app(NotificationService::class)->paidBySaldo($order);


                return response()->json([
                    'success' => true,
                    'message' => 'Pesanan berhasil dibayar dengan saldo.',
                    'orderId' => $orderId
                ], 201);
            }

            // --- Gateway Payment
            $paymentMethod = PaymentMethod::findOrFail($payment_method_id);

            if ($paymentMethod->provider === 'tripay') {
                $responseData = app(TripayService::class)->createTransaction(
                    $paymentMethod,
                    $orderId,
                    $product,
                    $final_price,
                    $email,
                    $whatsapp
                );
            } elseif ($paymentMethod->provider === 'paydisini') {
                $responseData = app(PaydisiniService::class)->createTransaction(
                    $orderId,
                    $final_price,
                    $paymentMethod->code,
                    $email,
                    $whatsapp,
                    $product->title
                );
            } elseif ($paymentMethod->provider === 'duitku') {
                $responseData = app(DuitkuService::class)->createTransaction(
                    $paymentMethod,
                    $orderId,
                    $product,
                    $final_price,
                    $email,
                    $whatsapp
                );
            } elseif ($paymentMethod->provider === 'tokopay') {
                $responseData = app(TokopayService::class)->createTransaction(
                    $orderId,
                    $final_price,
                    $paymentMethod->code,
                    $email,
                    $whatsapp,
                    $product->title,
                    $game->title,
                    $paymentMethod->name
                );
            } elseif ($paymentMethod->provider === 'ipaymu') {
                $responseData = app(IpaymuService::class)->createTransaction(
                    $orderId,
                    $final_price,
                    $paymentMethod->code,
                    $email,
                    $whatsapp,
                    $product->title,
                    $game->title,
                    $paymentMethod->name
                );
            } elseif ($paymentMethod->provider === 'manual') {
                /** @var \App\Models\Order $order */
                $responseData = app(PayManualService::class)->createTransaction($order, $paymentMethod);
            } elseif ($paymentMethod->provider === 'gopay_merchant') {
                $responseData = app(OdzreService::class)->createGopayOrder(
                    $orderId,
                    (int) $final_price
                );
            } elseif ($paymentMethod->provider === 'orderkouta') {
                $responseData = app(OdzreService::class)->createOrderkoutaOrder(
                    $orderId,
                    (int) $final_price
                );
            } elseif ($paymentMethod->provider === 'payin') {
                $expiredMinutes = (int) (Setting::where('key', 'payin.expired_minutes')->value('value') ?? 30);
                $responseData = app(PayinService::class)->createTransaction(
                    $orderId,
                    (int) $final_price,
                    $expiredMinutes
                );
            } elseif ($paymentMethod->provider === 'genspay') {
                // Metode GensPay: usdt_bsc untuk Crypto, selain itu qris
                $genspayMethod = ($paymentMethod->type === 'Crypto') ? 'usdt_bsc' : 'qris';
                $responseData = app(GenspayService::class)->createTransaction(
                    $orderId,
                    (int) $final_price,
                    $genspayMethod
                );
            } elseif ($paymentMethod->provider === 'odzre_pay') {
                $responseData = app(OdzrePayService::class)->createTransaction(
                    $orderId,
                    (int) $final_price,
                    $nickname,
                    $email,
                    $whatsapp,
                    "{$game->title} - {$product->title}"
                );
            } else {
                return response()->json(['message' => 'Metode pembayaran tidak dikenali.'], 400);
            }

            if (!$responseData['success']) {
                return response()->json([
                    'message' => $responseData['message'] ?? 'Gagal membuat transaksi.'
                ], 500);
            }

            $data = $responseData['data'];

            $paymentCode = $data['payment_code']
                ?? $data['qr_url']
                ?? $data['pay_code']
                ?? $data['pay_url']
                ?? $data['qrcode_url']
                ?? $data['virtual_account']
                ?? $data['checkout_url']
                ?? $data['vaNumber']
                ?? $data['qrString']
                ?? $data['paymentUrl']
                ?? $data['qr_link']
                ?? $data['qr_string']
                ?? $data['nomor_va']
                ?? null;

            $duitkuFee = ($data['amount'] ?? $final_price) - $final_price;
            if (!$useFrontendPricing) {
                $fee = $data['fee'] ?? $data['total_fee'] ?? $duitkuFee ?? 0;
            }

            // === Simpan order ===
            $order = Order::create([
                'user_id'        => $userId,
                'order_id'       => $orderId,
                'games'          => $game->title,
                'product'        => $product->title,
                'product_id'   => $product->id,
                'promotion_id' => $promo?->id,
                'type'           => $product->type,
                'code_product' => !empty($product->code_product)
                    ? $product->code_product
                    : $product->code,
                'id_games'       => $id_game,
                'server_games'   => $server_game,
                'nickname'       => $nickname,
                'email'          => $email,
                'whatsapp'       => $whatsapp,
                'price'          => $selling_price,
                'discount_price' => $discountPromo,
                'discount_voucher' => $discountVoucher ?? 0,
                'code_voucher'     => $voucherCode ?? null,
                'voucher_id'       => $voucher->id ?? null,
                'quantity'       => $quantity,
                'profit'         => $profit,
                'fee'            => $fee,
                'total_price'    => ($final_price),
                'payment_name'   => $data['payment_name'] ?? $data['service_name'] ?? $paymentMethod->name,
                'payment_method' => $paymentMethod->code,
                'payment_code'   => $paymentCode,
                'expired_time'   => is_numeric($data['expired_time'] ?? null)
                    ? $data['expired_time']
                    : strtotime('+60 minutes'),
                'payment_status' => 'UNPAID',
                'payment_instructions' => $data['instructions'] ?? $data['payment_guide'] ?? $data['panduan_pembayaran'] ?? null,
                'buy_status'     => 'Pending',
                'provider'       => $product->provider,
                'order_inputs' => $customInputs ?: null,

            ]);

            event(new RealtimeTransaction($order));

            if (!empty($order->email)) {
                dispatch(new SendOrderEmail($order));
            }

            app(NotificationService::class)->paymentWaiting($order);

            return response()->json([
                'success' => true,
                'message' => 'Pesanan Berhasil Dibuat!',
                'orderId' => $orderId
            ], 201);
        } catch (\Exception $e) {
            Log::error('Order Error: ' . $e->getMessage());
            return response()->json([
                'message' => 'Terjadi kesalahan saat memproses pesanan.',
                'error' => $e->getMessage()
            ], 500);
        }
    }


    private function handleProviderFailed(Order $order, string $message)
    {
        $order->update([
            'buy_status' => 'Gagal',
            'df_message' => $message,
        ]);

        if (strtolower($order->payment_method) === 'saldo') {
            app(\App\Services\RefundService::class)->refund(
                $order,
                'Refund otomatis: provider exception'
            );
        } else {
            $order->update([
                'payment_status' => 'FAILED',
            ]);
        }
    }



    public function show($orderId)
    {
        $order = Order::where('order_id', $orderId)->first();

        if (!$order) {
            return response()->json(['message' => 'Pesanan tidak ditemukan'], 404);
        }

        $game = Game::where('title', $order->games)->firstOrFail();

        $gameData = $game->toArray();
        $gameData['image'] = $game->image ? asset("storage/{$game->image}") : null;
        $gameData['banner'] = $game->banner ? asset("storage/{$game->banner}") : null;
        $gameData['logo'] = $game->logo ? asset("storage/{$game->logo}") : null;
        $gameData['character'] = $game->character ? asset("storage/{$game->character}") : null;

        return response()->json([
            'success' => true,
            'game' => $gameData,
            'order' => $order->only([
                'order_id',
                'user_id',
                'games',
                'product',
                'id_games',
                'server_games',
                'nickname',
                'price',
                'discount_price',
                'discount_voucher',
                'code_voucher',
                'email',
                'whatsapp',
                'quantity',
                'fee',
                'total_price',
                'payment_name',
                'payment_method',
                'payment_code',
                'expired_time',
                'payment_status',
                'payment_instructions',
                'buy_status',
                'serial_number',
                'order_inputs',
                'created_at',
                'updated_at'
            ]),

        ]);
    }
}
