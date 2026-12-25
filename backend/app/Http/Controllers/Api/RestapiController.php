<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use App\Models\{User, Product, Game, Deposit, GameAccount, PaymentMethod, Setting, SaldoLog, Order};
use App\Services\{DigiflazzService, VipResellerService, YigamesService, MoogoldService, AccountService, StockService, GamezoneService, MytopupkuService};
use App\Services\{BostGameService, ExcellStoreService, TokofransService, TokovoucherService, UniPlayService, NvdstoreService, ButterflyshopService};
use App\Services\RefundService;

class RestapiController extends Controller
{
    private function isSandbox(Request $request): bool
    {
        return $request->header('X-ENVIRONMENT') === 'sandbox'
            || $request->query('mode') === 'sandbox';
    }

    private function authUser(Request $request)
    {
        if ($this->isSandbox($request)) {
            return (object)[
                'id'           => 0,
                'name'         => 'Sandbox User',
                'email'        => 'sandbox@nvdstoreindonesia.com',
                'role'         => 'platinum',
                'membership'   => 'platinum',
                'saldo'        => 1500000,
                'phone_number' => '082277113307'
            ];
        }

        $apiKey = $request->bearerToken();
        if (!$apiKey) {
            return null;
        }

        return User::where('apikey', $apiKey)->first();
    }

    private function unauthorized()
    {
        return response()->json([
            'error'   => true,
            'code'    => 401,
            'message' => 'Unauthorized',
        ], 401);
    }

    public function category(Request $request)
    {
        $user = $this->authUser($request);
        if (!$user) return $this->unauthorized();

        $games = Game::where('status', 1)
            ->orderBy('sort')
            ->orderBy('id')
            ->get()
            ->map(function ($game) {
                return [
                    'id'    => $game->id,
                    'name'  => $game->title,
                    'slug'  => $game->slug,
                    'image' => $game->image ? asset('storage/' . $game->image) : null,
                ];
            })
            ->values();

        return response()->json([
            'error'   => false,
            'code'    => 200,
            'message' => 'Success',
            'data'    => $games,
        ]);
    }

    public function checkBalance(Request $request)
    {
        $user = $this->authUser($request);
        if (!$user) return $this->unauthorized();

        return response()->json([
            'error'   => false,
            'code'    => 200,
            'message' => 'Success',
            'data'    => [
                'name'       => $user->name,
                'email'      => $user->email,
                'membership' => $user->role,
                'phone_number' => $user->phone_number,
                'balance'    => number_format($user->saldo, 2, '.', ''),
            ]
        ]);
    }

    public function product(Request $request)
    {
        $user = $this->authUser($request);
        if (!$user) return $this->unauthorized();

        if ($this->isSandbox($request)) {
            return response()->json([
                'error'   => false,
                'code'    => 200,
                'message' => 'Products Simulation (Sandbox)',
                'data'    => [[
                    'code'        => '234',
                    'serviceName' => 'mlbb5',
                    'category'    => 'Mobile Legends',
                    'price'       => number_format(1000, 2, '.', ''),
                    'status'      => 'active',
                ]]
            ]);
        }

        // ====================================================
        // LANGKAH 1: Ambil semua game aktif, urutkan agar game
        // dengan vendors lebih spesifik diproses duluan
        // ====================================================
        $games = Game::where('status', 1)->orderBy('sort')->orderBy('id')->get();

        // Kumpulkan semua brand dari semua game.
        // Fallback: sertakan game.brand (single) untuk game yang brands-nya kosong,
        // agar produk tidak hilang dari daftar (paritas dengan halaman toko).
        $allBrands = [];
        foreach ($games as $game) {
            $brands = $game->brands ?? [];
            if (empty($brands) && !empty($game->brand)) {
                $brands = [$game->brand];
            }
            foreach ($brands as $brand) {
                $allBrands[] = $brand;
            }
        }
        $allBrands = array_values(array_unique($allBrands));

        if (empty($allBrands)) {
            return response()->json([
                'error'   => true,
                'code'    => 404,
                'message' => 'No products found',
                'data'    => []
            ]);
        }

        // ====================================================
        // LANGKAH 2: Ambil SEMUA produk aktif yang brand-nya
        // terdaftar di salah satu game (1x query saja)
        // ====================================================
        $allProducts = Product::where('status', 1)
            ->whereIn('brand', $allBrands)
            ->orderBy('title')
            ->get();

        if ($allProducts->isEmpty()) {
            return response()->json([
                'error'   => true,
                'code'    => 404,
                'message' => 'No products found',
                'data'    => []
            ]);
        }

        // ====================================================
        // LANGKAH 3: Iterasi per game, assign produk ke game
        // yang cocok (brand + vendor). Setiap produk hanya
        // masuk ke 1 game (first match wins, no duplicate).
        // Game dengan vendors spesifik diproses duluan.
        // ====================================================
        $role = strtolower($user->role ?? 'basic');
        $result = collect();
        $assignedIds = [];

        // Proses game yang punya vendors duluan (lebih spesifik)
        $sortedGames = $games->sortBy(function ($game) {
            return empty($game->vendors) ? 1 : 0;
        });

        foreach ($sortedGames as $game) {
            $brands = $game->brands ?? [];
            if (empty($brands) && !empty($game->brand)) {
                $brands = [$game->brand];
            }
            if (empty($brands)) continue;

            $vendors = array_map('strtolower', $game->vendors ?? []);
            $types   = $game->types ?? [];

            foreach ($allProducts as $product) {
                // Skip kalau sudah di-assign ke game lain
                if (in_array($product->id, $assignedIds)) continue;

                // Cek apakah brand produk ada di brands game ini
                if (!in_array($product->brand, $brands)) continue;

                // Kalau game punya vendors, cek provider produk harus cocok
                if (!empty($vendors) && !in_array(strtolower($product->provider ?? ''), $vendors)) {
                    continue;
                }

                // Kalau game punya types, cek type produk harus cocok (hanya untuk Digiflazz)
                // Gamezone dll tidak pakai custom type, jadi di-skip
                if (!empty($types) && strtolower($product->provider ?? '') === 'digiflazz' && !in_array($product->type, $types)) {
                    continue;
                }

                // ✅ Cocok! Assign produk ke game ini
                $assignedIds[] = $product->id;

                $price = match ($role) {
                    'seller'   => $product->selling_price_seller ?? $product->selling_price_reseller ?? $product->selling_price,
                    'reseller' => $product->selling_price_reseller ?? $product->selling_price,
                    'platinum' => $product->selling_price_platinum ?? $product->selling_price,
                    'gold'     => $product->selling_price_gold ?? $product->selling_price,
                    default    => $product->selling_price,
                };

                $result->push([
                    'code'        => $product->code,
                    'serviceName' => $product->title,
                    'category'    => $game->title,
                    'price'       => round($price, 0),
                    'status'      => $product->status == 1 ? 'active' : 'inactive',
                ]);
            }
        }

        return response()->json([
            'error'   => false,
            'code'    => 200,
            'message' => 'Success',
            'data'    => $result->values()
        ]);
    }

    public function order(Request $request)
    {
        $user = $this->authUser($request);
        if (!$user) return $this->unauthorized();

        $sandbox = $this->isSandbox($request);
        $data    = $request->all();

        $validator = Validator::make($data, [
            'code'           => 'required|exists:products,code',
            'referenceNumber' => 'required|string',
            'quantity'        => 'nullable|integer|min:1',
            'data'           => 'required|string',
            'telp'           => ['nullable', 'numeric', 'digits_between:9,13'],
            'callback_url'   => 'nullable|url'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error'   => true,
                'code'    => 422,
                'message' => $validator->errors()->first()
            ], 422);
        }

        try {
            DB::beginTransaction();
            $recentOrder = Order::where('ref_id', $data['referenceNumber'])->first();
            if ($recentOrder) {
                return response()->json([
                    'success' => false,
                    'message' => 'Duplicate order detected. Reference number already used.'
                ], 409);
            }

            $product = Product::where('code', $data['code'])->where('status', 1)->first();
            if (!$product) {
                return response()->json([
                    'error'   => true,
                    'code'    => 404,
                    'message' => 'Product not found or inactive'
                ]);
            }

            // Cari game berdasarkan brands (JSON array) + filter vendor agar match spesifik
            $game = Game::where('status', 1)
                ->whereJsonContains('brands', $product->brand)
                ->get()
                ->sortBy(function ($g) {
                    // Prioritaskan game yang punya vendors (lebih spesifik)
                    return empty($g->vendors) ? 1 : 0;
                })
                ->first(function ($g) use ($product) {
                    $vendors = array_map('strtolower', $g->vendors ?? []);
                    // Jika game punya vendors, pastikan provider produk cocok
                    if (!empty($vendors)) {
                        return in_array(strtolower($product->provider ?? ''), $vendors);
                    }
                    // Jika game tidak punya vendors, cocokkan semua
                    return true;
                });

            // Fallback: cari pakai kolom brand lama (single)
            if (!$game) {
                $game = Game::where('status', 1)
                    ->where('brand', $product->brand)
                    ->first();
            }

            if (!$game) {
                DB::rollBack();
                return response()->json([
                    'error'   => true,
                    'code'    => 404,
                    'message' => 'Game not found from product data'
                ]);
            }

            // ← Tambahkan di sini
            $qty = isset($data['quantity']) ? intval($data['quantity']) : 1;
            if ($qty < 1) $qty = 1;

            $role = strtolower($user->role ?? 'basic');

            $price_per_item = match ($role) {
                'seller'   => $product->selling_price_seller ?? $product->selling_price_reseller ?? $product->selling_price,
                'reseller' => $product->selling_price_reseller ?? $product->selling_price,
                'platinum' => $product->selling_price_platinum ?? $product->selling_price,
                'gold'     => $product->selling_price_gold ?? $product->selling_price,
                default    => $product->selling_price, // Tapi ROLE tidak diubah
            };

            $price = $price_per_item * $qty;

            $uidZone = explode('|', $data['data']);
            $uid     = trim($uidZone[0] ?? '');
            $zone    = trim($uidZone[1] ?? '');

            $whatsapp = $user->phone_number;

            // Jika kosong, order tidak boleh jalan
            if (!$whatsapp) {
                return response()->json([
                    'error'   => true,
                    'code'    => 404,
                    'message' => 'Phone number required (user phone_number is empty)',
                ], 404);
            }

            // Bersihkan format nomor (hapus spasi, +, dash)
            $whatsapp = preg_replace('/\D/', '', $whatsapp);

            // Batasi maksimal 13 digit
            $whatsapp = substr($whatsapp, 0, 13);

            if (!$sandbox && $user->saldo < $price) {
                DB::rollBack();
                return response()->json([
                    'error'   => true,
                    'code'    => 400,
                    'message' => 'Insufficient balance'
                ]);
            }

            $prefix = Setting::where('key', 'general.order_prefix')->value('value') ?? 'INV';

            $orderId = $sandbox
                ? $prefix . '-SANDBOX-' . strtoupper(bin2hex(random_bytes(6)))
                : $prefix . '-API-' . strtoupper(bin2hex(random_bytes(6)));

            $order = Order::create([
                'user_id'        => $user->id,
                'order_id'       => $orderId,
                'ref_id'         => $data['referenceNumber'],
                'games'          => $game->title,
                'product'        => $product->title,
                'type'           => $product->type,
                'code_product'   => $product->code,
                'id_games'       => $uid,
                'server_games'   => $zone,
                'nickname'       => $data['nickname'] ?? '',
                'email'          => $data['email'] ?? $user->email,
                'discount_price' => $product->promo_price,
                'whatsapp'       => $whatsapp,
                'fee'            => 0,
                'quantity'      => $qty,
                'price'         => $price_per_item,
                'profit'         => $product->profit ?? 0,
                'provider'       => $product->provider,
                'total_price'    => $price,
                'payment_method' => $sandbox ? 'sandbox' : 'saldo',
                'payment_name'   => $sandbox ? 'Sandbox' : 'Saldo',
                'payment_code'   => ($sandbox ? 'SANDBOX-' : 'SALDO-') . strtoupper(bin2hex(random_bytes(4))),
                'payment_status' => 'PAID',
                'expired_time'   => now()->addMinutes(60),
                'buy_status'     => $sandbox ? 'Sukses' : 'Proses',
                'callback_url'   => $data['callback_url'] ?? null,
                'note'           => 'Order Created - ' . $game->title . ' - ' . $product->title,
                'source'         => 'api',
                'is_sandbox'     => $sandbox,
            ]);

            if (!$sandbox) {
                $user->decrement('saldo', $price);

                SaldoLog::create([
                    'user_id'       => $user->id,
                    'type'          => 'debit',
                    'amount'        => $price,
                    'amount_before' => $user->saldo + $price,
                    'amount_after'  => $user->saldo,
                    'description'   => 'Pembelian produk: ' . $product->title,
                    'order_id'      => $orderId,
                ]);

                try {
                    app(\App\Services\OrderProviderDispatcher::class)->dispatch($order);
                } catch (\Throwable $e) {
                    Log::error("❌ [DISPATCH] Gagal kirim order {$order->order_id}: " . $e->getMessage());
                }
            }

            DB::commit();

            $this->sendCallback($order);

            return response()->json([
                'error'   => false,
                'code'    => 200,
                'message' => $sandbox ? 'Order Simulation (Sandbox)' : 'Order Created',
                'data'    => [
                    'invoice_number' => $order->order_id,
                    'ServiceName'    => $order->product,
                    'price'          => $order->price,
                    'game'           => $order->games,
                    'uid'            => $order->id_games,
                    'server'         => $order->server_games,
                    'created_at'     => $order->created_at->toIso8601String(),
                ]
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('[Order API] Error order: ' . $e->getMessage());
            return response()->json([
                'error'   => true,
                'code'    => 500,
                'message' => 'Server error'
            ]);
        }
    }

    public function sendCallback(Order $order)
    {
        if (empty($order->callback_url)) return;

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->post($order->callback_url, [
                'reference'     => $order->order_id,
                'status'        => $order->buy_status,
                'message'       => $order->df_message ?? 'Order processed',
                'serial_number' => $order->serial_number,
            ]);

            Log::info("Callback sent to {$order->callback_url} for order {$order->order_id}. Response: " . $response->body());
        } catch (\Exception $e) {
            Log::error("Callback failed for order {$order->order_id}: " . $e->getMessage());
        }
    }

    public function callbackReceiver(Request $request)
    {
        $validated = $request->validate([
            'reference'     => 'required|string',
            'status'        => 'required|string|in:Sukses,Gagal,Proses,Sandbox - Sukses',
            'message'       => 'nullable|string',
            'serial_number' => 'nullable|string',
        ]);

        $order = Order::where('order_id', $validated['reference'])->first();
        if (!$order) {
            return response()->json([
                'error'   => true,
                'code'    => 404,
                'message' => 'Order not found'
            ], 404);
        }

        $order->update([
            'buy_status'    => $validated['status'],
            'df_message'    => $validated['message'] ?? $order->df_message,
            'serial_number' => $validated['serial_number'] ?? $order->serial_number,
        ]);

        return response()->json([
            'error'   => false,
            'code'    => 200,
            'message' => 'Callback processed',
        ]);
    }

    public function checkStatus(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error'   => true,
                'code'    => 422,
                'message' => $validator->errors()->first(),
                'data'    => null
            ], 422);
        }

        $order = Order::where('order_id', $request->order_id)->first();

        if (!$order) {
            return response()->json([
                'error'   => true,
                'code'    => 404,
                'message' => 'Order not found',
                'data'    => null
            ], 404);
        }

        return response()->json([
            'error'   => false,
            'code'    => 0,
            'message' => 'Transaction found',
            'data'    => [
                'invoice'            => $order->order_id,
                'product_name'       => $order->product,
                'transaction_status' => $order->buy_status,
                'serial_number'      => $order->serial_number,
                'note'               => $order->df_message,
                'created_at'         => $order->created_at->toIso8601String(),
            ]
        ]);
    }

    public function depositMethods(Request $request)
    {
        $user = $this->authUser($request);
        if (!$user) return $this->unauthorized();

        $methods = \App\Models\PaymentMethod::depositList();

        return response()->json([
            'error'   => false,
            'code'    => 200,
            'message' => 'Success',
            'data'    => $methods
        ]);
    }

    public function deposit(Request $request)
    {
        $user = $this->authUser($request);
        if (!$user) return $this->unauthorized();

        $sandbox = $this->isSandbox($request);

        $validator = Validator::make($request->all(), [
            'payment_method_code' => 'required|exists:payment_methods,code',
            'amount'              => 'required|numeric|min:1000',
            'referenceNumber'     => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error'   => true,
                'code'    => 422,
                'message' => $validator->errors()->first()
            ], 422);
        }

        try {
            DB::beginTransaction();

            // 🔎 VALIDASI PAYMENT METHOD
            $payment = PaymentMethod::where('code', $request->payment_method_code)
                ->where('is_deposit', true)
                ->where('status', true)
                ->first();

            if (!$payment) {
                return response()->json([
                    'error'   => true,
                    'code'    => 404,
                    'message' => 'Payment method not valid for deposit'
                ], 404);
            }

            $amount = (int) $request->amount;

            // 💰 VALIDASI MIN MAX
            if (!is_null($payment->minimum_amount) && $amount < $payment->minimum_amount) {
                return response()->json([
                    'error' => true,
                    'message' => 'Minimum deposit Rp ' . number_format($payment->minimum_amount, 0, ',', '.'),
                ], 400);
            }

            if (!is_null($payment->maximum_amount) && $amount > $payment->maximum_amount) {
                return response()->json([
                    'error' => true,
                    'message' => 'Maximum deposit Rp ' . number_format($payment->maximum_amount, 0, ',', '.'),
                ], 400);
            }

            // 💰 HITUNG FEE
            $feeFlat    = (float) ($payment->fee ?? 0);
            $feePercent = (float) ($payment->fee_percent ?? 0);

            $percentFee = floor(($feePercent * $amount) / 100);
            $feeTotal   = $feeFlat + $percentFee;

            $total = $amount + $feeTotal;

            // 🔑 GENERATE INVOICE
            $prefix = Setting::where('key', 'general.order_prefix')->value('value') ?? 'NVD';
            $invoice = strtoupper($prefix) . 'DEPO' . now()->format('dmyHis') . rand(100, 999);

            // 🧾 CREATE DEPOSIT (UNPAID)
            $deposit = Deposit::create([
                'user_id'           => $user->id,
                'payment_method_id' => $payment->id,
                'invoice_number'    => $invoice,
                'payment_name'      => $payment->name,
                'payment_method'    => $payment->code,
                'payment_code'      => null, // 🔥 nanti diisi dari gateway
                'amount'            => $amount,
                'fee'               => $feeTotal,
                'total_amount'      => $total,
                'payment_status'    => 'UNPAID',
                'status_desc'       => 'Menunggu pembayaran',
                'expired_at'        => now()->addMinutes(30),
            ]);

            // ======================================================
            // 🔥 HANDLE PROVIDER (DUITKU / MANUAL)
            // ======================================================
            $paymentDetails = [];

            if (!$sandbox && $payment->provider === 'duitku') {

                $fakeProduct = (object)[
                    'title' => 'Deposit Saldo'
                ];

                $response = app(\App\Services\DuitkuService::class)->createTransaction(
                    $payment,
                    $invoice,
                    $fakeProduct,
                    (int) $total,
                    $user->email,
                    $user->phone_number
                );

                if (!($response['success'] ?? false)) {
                    DB::rollBack();
                    return response()->json([
                        'error' => true,
                        'message' => $response['message'] ?? 'Gagal create transaksi'
                    ], 400);
                }

                $data = $response['data'];

                // 🔥 ambil semua kemungkinan
                $paymentCode =
                    $data['qrString'] ??
                    $data['vaNumber'] ??
                    $data['paymentUrl'] ??
                    $data['reference'] ??
                    null;

                $paymentDetails = [
                    'account_name'   => $data['account_name'] ?? $payment->account_name,
                    'account_number' => $data['account_number'] ?? $payment->account_number,
                    'pay_url'        => $data['paymentUrl'] ?? null,
                    'qr_string'      => $data['qrString'] ?? null,
                ];

                $deposit->update([
                    'payment_code' => $paymentCode,
                    'payment_instructions' => [
                        'pay_url'   => $data['paymentUrl'] ?? null,
                        'qr_string' => $data['qrString'] ?? null,
                    ]
                ]);
            } else {
                // 🔥 MANUAL / NON GATEWAY
                $paymentDetails = [
                    'account_name'   => $payment->account_name,
                    'account_number' => $payment->account_number,
                    'manual_qris'    => $payment->manual_qris,
                ];
            }

            DB::commit();

            return response()->json([
                'error'   => false,
                'code'    => 200,
                'message' => 'Deposit Created',
                'data'    => [
                    'deposit' => $deposit,
                    'payment' => $paymentDetails
                ]
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('[Deposit API] Error: ' . $e->getMessage());

            return response()->json([
                'error'   => true,
                'code'    => 500,
                'message' => 'Server error'
            ]);
        }
    }

    public function addBalance(Request $request)
    {
        $user = $this->authUser($request);
        if (!$user) return $this->unauthorized();

        // 🔒 HANYA ADMIN
        if (strtolower($user->role ?? '') !== 'admin') {
            return response()->json([
                'error' => true,
                'code'  => 403,
                'message' => 'Forbidden: Admin only'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'email'  => 'required|email|exists:users,email',
            'amount' => 'required|numeric|min:1',
            'note'   => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => true,
                'code'  => 422,
                'message' => $validator->errors()->first()
            ], 422);
        }

        try {
            DB::beginTransaction();

            $targetUser = User::where('email', $request->email)->first();

            if (!$targetUser) {
                return response()->json([
                    'error' => true,
                    'message' => 'User not found'
                ], 404);
            }

            $amount = (int) $request->amount;
            $before = $targetUser->saldo;

            // 💰 TAMBAH SALDO
            $targetUser->increment('saldo', $amount);

            // 🧾 LOG
            SaldoLog::create([
                'user_id'       => $targetUser->id,
                'type'          => 'credit',
                'amount'        => $amount,
                'amount_before' => $before,
                'amount_after'  => $targetUser->saldo,
                'description'   => $request->note ?? 'Topup via API (Admin)',
                'order_id'      => 'ADMIN-' . strtoupper(bin2hex(random_bytes(4))),
            ]);

            DB::commit();

            return response()->json([
                'error' => false,
                'code'  => 200,
                'message' => 'Balance added successfully',
                'data' => [
                    'user' => $targetUser->email,
                    'amount' => $amount,
                    'balance_before' => $before,
                    'balance_after'  => $targetUser->saldo,
                ]
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('[Add Balance API] ' . $e->getMessage());

            return response()->json([
                'error' => true,
                'code'  => 500,
                'message' => 'Server error'
            ]);
        }
    }
}
