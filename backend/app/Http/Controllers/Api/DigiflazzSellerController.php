<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use App\Models\Product;
use App\Models\Game;
use App\Models\DigiflazzSellerOrder;
use App\Models\Setting;
use App\Http\Controllers\Api\ApiCheckController;

class DigiflazzSellerController extends Controller
{
    protected $digiflazzUsername;
    protected $digiflazzApiKey;
    protected $digiflazzApiUrl;

    public function __construct()
    {
        $this->digiflazzUsername = Setting::where('key', 'digi.usernameseller')->value('value');
        $this->digiflazzApiKey   = Setting::where('key', 'digi.apikeyseller')->value('value');
        $this->digiflazzApiUrl   = 'https://api.digiflazz.com/v1/transaction';
    }

    public function handle(Request $request)
    {

        $ip = $request->header('X-Forwarded-For') ?? $request->ip();

        Log::info('📩 [DigiflazzSeller] Callback diterima', [
            'ip'         => $ip,
            'ref_id'     => $request->ref_id,
            'pulsa_code' => $request->pulsa_code,
            'hp'         => $request->hp,
            'price'      => $request->price,
        ]);
        if (
            !$request->filled(['username', 'commands', 'ref_id', 'hp', 'pulsa_code', 'sign', 'price']) ||
            $ip !== "52.74.250.133"
        ) {
            return response()->json(['status' => false]);
        }

        // 🔹 Validasi signature
        $expectedSign = md5($this->digiflazzUsername . $this->digiflazzApiKey . $request->ref_id);
        if ($request->sign !== $expectedSign) {
            return $this->invalidAuthResponse($request);
        }

        $pulsaCode = strtoupper($request->pulsa_code ?? '');

        // 🔹 Hardcode produk dummy khusus CHECKNAME-ML
        if ($pulsaCode === 'CHECKNAME-ML') {
            $product = (object) [
                'code' => 'CHECKNAME-ML',
                'custom_code' => 'CHECKNAME-ML',
                'title' => 'Check Name Mobile Legends',
                'brand' => 'MOBILE LEGENDS',
                'provider' => 'checkname',
                'type' => 'check',
                'seller_price' => 10,
                'selling_price_gold' => 15,
                'slug' => 'mobile-legends',
            ];
        } else {
            $product = Product::where('code', $pulsaCode)->first();
            if (!$product) {
                Log::warning("[DigiflazzSeller] Produk dengan code {$pulsaCode} tidak ditemukan.");
                return $this->productUnavailableResponse($request);
            }
        }

        // 🔹 Validasi harga
        $price  = $product->selling_price_gold ?? 0;
        $modal  = $product->seller_price ?? 0;
        $profit = $price - $modal;

        if ($product->code !== 'CHECKNAME-ML' && (float) $request->price < $price) {
            Log::warning('[DigiflazzSeller] Harga dari Digiflazz lebih rendah dari harga sistem', [
                'product_code' => $product->code,
                'brand'        => $product->brand,
                'price_request' => $request->price,
                'price_system' => $price,
            ]);

            return response()->json([
                'data' => [
                    'ref_id'  => $request->ref_id,
                    'status'  => "2",
                    'code'    => $pulsaCode,
                    'hp'      => $request->hp,
                    'rc'      => "16",
                    'message' => "PRICE MISMATCH — TRANSACTION REJECTED",
                    'price'   => strval($price),
                    'tr_id'   => $request->ref_id,
                    'sn'      => "INVALID PRICE",
                    'balance' => strval(1000000)
                ]
            ]);
        }

        $digiflazzOrder = DigiflazzSellerOrder::where('reference_number', $request->ref_id)->first();
        if ($digiflazzOrder) {
            return $this->existingOrderResponse($digiflazzOrder, $product, $request, $price);
        }

        $prefix   = Setting::where('key', 'general.order_prefix')->value('value') ?? 'NVD';
        $orderId  = strtoupper($prefix) . 'TRXDS' . now()->format('dmyHis') . rand(100, 999);

        $brandName = strtolower(trim($product->brand));
        $title     = strtolower($product->title);

        $game = Game::whereNotNull('slug')
            ->where('slug', '!=', '')
            ->get()
            ->filter(function ($g) use ($brandName) {
                return str_contains($brandName, strtolower($g->brand));
            })
            ->first();

        $gameSlug = $game->slug ?? null;
        $target   = $request->hp;
        $zone     = null;
        $username = null;


        // === MOBILE LEGENDS ===
        if (preg_match("/mobile\s+legends?/i", $title) || in_array($gameSlug, ['mobile-legends', 'mobile-legends-id', 'mobile-legends-indonesia', 'mobile-legends-region-brazil', 'mobile-legends-region-philippines', 'mobile-legends-turkey', 'mobile-legends-malaysia-singapura', 'mobile-legends-region-global-non-sea', 'mobile-legends-russia'])) {

            $hpLen = strlen($request->hp);
            $target = null;
            $zone   = null;

            // === Format standar ===
            if ($hpLen == 13) {
                $target = substr($request->hp, 0, 9);
                $zone   = substr($request->hp, 9, 4);
            } else if ($hpLen == 15) {
                $target = substr($request->hp, 0, 10);
                $zone   = substr($request->hp, 10, 5);
            } else if ($hpLen == 10) {
                $target = substr($request->hp, 0, 6);
                $zone   = substr($request->hp, 6, 4);
            } else if ($hpLen == 12) {
                $target = substr($request->hp, 0, 8);
                $zone   = substr($request->hp, 8, 4);
            } else if ($hpLen == 11) {
                $target = substr($request->hp, 0, 7);
                $zone   = substr($request->hp, 7, 4);

                // === Format 14 perlu fallback ===
            } else if ($hpLen == 14) {

                // Coba 10 + 4
                $target = substr($request->hp, 0, 10);
                $zone   = substr($request->hp, 10, 4);

                $apiCheck = new ApiCheckController();
                $checkResponse = $apiCheck->check($target, $zone, 'mobile-legends')->getData(true);

                // Jika hasil username kosong → fallback ke 9 + 5
                if (!isset($checkResponse['data']['username']) || empty($checkResponse['data']['username'])) {

                    $target = substr($request->hp, 0, 9);
                    $zone   = substr($request->hp, 9, 5);

                    Log::info('[Mobile Legends] Format 14 fallback ke 9+5', [
                        'target' => $target,
                        'zone'   => $zone,
                    ]);
                }
            } else {

                Log::error('[Mobile Legends] Format ID tidak valid', [
                    'hp' => $request->hp
                ]);

                return $this->incorrectDestinationResponse($request, $product);
            }

            // === Validasi Nickname paling akhir ===
            $apiCheck = new ApiCheckController();
            $cek = $apiCheck->check($target, $zone, 'mobile-legends')->getData(true);

            if (!isset($cek['data']['username']) || empty($cek['data']['username'])) {
                Log::warning('[Mobile Legends] Username tidak ditemukan', [
                    'target' => $target,
                    'zone'   => $zone
                ]);
                return $this->incorrectDestinationResponse($request, $product);
            }

            $username = $cek['data']['username'];

            Log::info('[Mobile Legends] Parsed OK', [
                'target'   => $target,
                'zone'     => $zone,
                'username' => $username
            ]);
        }


        // === FREE FIRE ===
        if (preg_match("/free\s*fire/i", $title)) {
            $apiCheck   = new ApiCheckController();
            $cek        = $apiCheck->check($target, null, 'free-fire')->getData(true);
            $username   = $cek['data']['username'] ?? '';
            if (empty($username)) {
                return $this->incorrectDestinationResponse($request, $product);
            }
        }

        // === PUBG MOBILE ===
        if (
            preg_match("/pubg|pubg\s*mobile|pubgm/i", $title)
            || in_array($gameSlug, ['pubg-mobile', 'pubgm', 'pubg'])
        ) {

            $uid = $request->hp;

            // === Validasi dasar panjang UID ===
            $uidLen = strlen($uid);

            if ($uidLen < 6 || $uidLen > 20 || !ctype_digit($uid)) {
                Log::warning('[PUBG] Format UID tidak valid', [
                    'uid' => $uid
                ]);

                return $this->incorrectDestinationResponse($request, $product);
            }

            // === Cek nickname via API ===
            $apiCheck = new ApiCheckController();
            $cek      = $apiCheck->check($uid, null, 'pubg-mobile')->getData(true);

            if (!isset($cek['data']['username']) || empty($cek['data']['username'])) {

                Log::warning('[PUBG] Username tidak ditemukan', [
                    'uid' => $uid
                ]);

                return $this->incorrectDestinationResponse($request, $product);
            }

            $username = $cek['data']['username'];

            Log::info('[PUBG] Parsed OK', [
                'uid'      => $uid,
                'username' => $username
            ]);
        }


        try {
            DB::beginTransaction();

            $digiflazzOrder = DigiflazzSellerOrder::create([
                'order_id'          => $orderId,
                'ref_id'            => $request->ref_id,
                'reference_number'  => $request->ref_id,
                'product'           => $product->title,
                'code_product'      => $product->custom_code ?: $product->code,
                'type'              => $product->type,
                'provider'          => $product->provider,
                'target'            => $target,
                'zone'              => $zone,
                'username'          => $username ?? null,
                'price'             => $price,
                'seller_price'      => $modal,
                'profit'            => $profit,
                'buy_status'        => 'Sukses',
                'note'              => 'Pembelian: ' . $product->title,
            ]);

            DB::commit();

            $provider = strtolower($digiflazzOrder->provider ?? '');
            if ($provider === 'bostgame') {

                $this->processBostGame($digiflazzOrder);

                return $this->existingOrderResponse($digiflazzOrder, $product, $request, $price);
            } elseif ($provider === 'moogold') {

                $this->processMooGold($digiflazzOrder);

                return $this->existingOrderResponse($digiflazzOrder, $product, $request, $price);
            } elseif ($provider === 'yigames') {

                $this->processYigames($digiflazzOrder);
                return $this->existingOrderResponse($digiflazzOrder, $product, $request, $price);
            } elseif ($provider === 'tokofrans') {

                $this->processTokofrans($digiflazzOrder);
                return $this->existingOrderResponse($digiflazzOrder, $product, $request, $price);
            } elseif ($provider === 'checkname') {

                $digiflazzOrder->buy_status = 'Sukses';
                $digiflazzOrder->save();
                $this->processCheckNameTransaction($digiflazzOrder, $product->slug ?? null);
                return $this->existingOrderResponse($digiflazzOrder, $product, $request, $price);
            }

            return $this->pendingResponse($request, $price);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('[DigiflazzSeller] Order creation failed', ['error' => $e->getMessage()]);
            return $this->orderFailResponse($request, $price);
        }
    }


    private function processTokofrans(DigiflazzSellerOrder $order): void
    {
        try {
            $settings = Setting::all()->pluck('value', 'key')->toArray();
            $apiKey   = $settings['tokofrans.api_key'] ?? env('TOKOFRANS_API_KEY');

            if (!$apiKey) {
                throw new \Exception('API Key Tokofrans belum diatur');
            }

            // target format: id|server (server optional)
            $target = $order->target;
            if (!empty($order->zone)) {
                $target .= '|' . $order->zone;
            }

            $payload = [
                'api_key'    => $apiKey,
                'action'     => 'order',
                'service_id' => $order->code_product,
                'target'     => $target,
                'kontak'     => '6280000000000', // Digiflazz tidak kirim WA
                'PartnerID'  => $order->order_id,
            ];

            Log::info('📤 [TOKOFRANS] Sending seller order', [
                'order_id' => $order->order_id,
                'payload'  => $payload,
            ]);

            $response = Http::asForm()
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->post('https://tokofrans.com/api/orderv2', $payload);

            $json = $response->json() ?? [];

            if (!$response->successful() || !($json['status'] ?? false)) {

                Log::error('❌ [TOKOFRANS] Order failed', [
                    'order_id' => $order->order_id,
                    'status'   => $response->status(),
                    'body'     => $response->body(),
                ]);

                $order->update([
                    'buy_status' => 'Gagal',
                    'df_message' => $json['msg'] ?? 'Gagal order ke Tokofrans',
                ]);

                return;
            }

            $data = $json['data'] ?? [];

            // Tokofrans async → PROSES
            $order->update([
                'buy_status'    => 'Proses',
                'ref_id'        => $data['id'] ?? $order->ref_id,
                'serial_number' => $data['service_name'] ?? null,
                'df_message'    => $json['msg'] ?? 'Pesanan diproses Tokofrans',
            ]);

            Log::info('✅ [TOKOFRANS] Order accepted', [
                'order_id' => $order->order_id,
                'data'     => $data,
            ]);
        } catch (\Throwable $e) {

            Log::error('⚠️ [TOKOFRANS] Exception', [
                'order_id' => $order->order_id,
                'error'    => $e->getMessage(),
            ]);

            $order->update([
                'buy_status' => 'Gagal',
                'df_message' => 'Exception Tokofrans: ' . $e->getMessage(),
            ]);
        }
    }



    private function processYigames(DigiflazzSellerOrder $order): void
    {
        try {
            $settings    = Setting::all()->pluck('value', 'key')->toArray();

            $secretToken = $settings['yigames.secret_token'] ?? env('YIGAMES_SECRET_TOKEN');
            $apiKey      = $settings['yigames.api_key'] ?? env('YIGAMES_API_KEY');
            $callbackUrl = rtrim(env('APP_URL'), '/') . '/api/yigames/callback';
            $settings = Setting::all()->pluck('value', 'key')->toArray();

            $waAdmin = $settings['sosmed.wa'] ?? null;

            if (!$waAdmin) {
                throw new \Exception('Nomor WhatsApp Admin (sosmed.wa) belum diatur.');
            }

            if (!$secretToken || !$apiKey) {
                throw new \Exception("Credential YIGAMES belum diatur.");
            }

            // 🔧 Format 'data' EXACT sesuai dokumentasi YIGAMES
            $parts = [];

            if (!empty($order->target)) {
                $parts[] = trim($order->target);
            }

            if (!empty($order->zone)) {
                $parts[] = trim($order->zone);
            }

            $dataString = implode('|', $parts);

            // 🔥 Payload sesuai dokumentasi
            $payload = [
                'code'            => $order->code_product,
                'referenceNumber' => $order->order_id,
                'data'            => $dataString,
                'telp'            => $waAdmin,
                'callback_url'    => $callbackUrl,
            ];

            Log::info("📤 [YIGAMES] Sending seller order", $payload);

            $response = Http::withOptions(['force_ip_resolve' => 'v4'])
                ->withHeaders([
                    'Authorization' => "Bearer {$secretToken}",
                    'X-API-KEY'     => $apiKey,
                    'Accept'        => 'application/json',
                ])
                ->post('https://api.yigames.id/api/v2/order', $payload);

            $json = $response->json() ?? [];

            if (!$response->successful()) {

                $order->update([
                    'buy_status' => 'Gagal',
                    'df_message' => $json['message'] ?? 'Gagal order ke YIGAMES',
                ]);

                Log::error("❌ [YIGAMES] Error order", [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);

                return;
            }

            // Respons YIGAMES
            $data = $json['data'] ?? [];

            $order->update([
                'buy_status'    => 'Proses',
                'ref_id'        => $data['invoice_number'] ?? $order->ref_id,
                'serial_number' => $data['serial_number'] ?? null,
                'df_message'    => $json['message'] ?? 'Order YIGAMES dikirim',
            ]);

            Log::info("✅ [YIGAMES] Order accepted", $data);
        } catch (\Throwable $e) {

            Log::error("⚠️ [YIGAMES] Exception {$order->reference_number}", [
                'error' => $e->getMessage(),
            ]);

            $order->update([
                'buy_status' => 'Gagal',
                'df_message' => "Exception YIGAMES: " . $e->getMessage(),
            ]);
        }
    }


    private function processBostGame(DigiflazzSellerOrder $order): void
    {
        try {
            // ambil API Key dan callback URL langsung dari setting/env
            $settings = Setting::all()->pluck('value', 'key')->toArray();
            $apiKey = $settings['bostgame.api_key'] ?? env('BOSTGAME_API_KEY');
            $callbackUrl = rtrim(env('APP_URL'), '/') . '/api/bostgame/callback';
            $endpoint = 'https://api.bostgame.com/v2/order';

            if (!$apiKey) {
                throw new \Exception('API key BOSTGAME belum diatur.');
            }

            // validasi dan payload
            $payload = [
                'product_code' => $order->code_product,
                'user_id'      => $order->target,
                'server_id'    => $order->zone,
                'trx_id'       => $order->order_id,
                'callback_url' => $callbackUrl,
            ];

            Log::info("📤 [BOSTGAME] Sending order", [
                'endpoint' => $endpoint,
                'payload' => $payload,
            ]);

            $response = Http::withOptions(['force_ip_resolve' => 'v4'])
                ->withHeaders([
                    'Authorization' => $apiKey,
                    'Accept'        => 'application/json',
                    'Content-Type'  => 'application/json',
                ])->post($endpoint, $payload);

            $json = $response->json() ?? [];

            if (!$response->successful()) {
                $order->update([
                    'buy_status' => 'Gagal',
                    'df_message' => $this->mapBostMessage($json['message'] ?? 'UNKNOWN_ERROR'),
                ]);
                Log::error("❌ [BOSTGAME] API Error", [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);
                return;
            }

            $data = $json['data'] ?? [];
            $status = strtoupper($data['status'] ?? '');
            $message = $json['message'] ?? 'Order berhasil dikirim ke BOSTGAME';

            $map = [
                'SUCCESS' => 'Sukses',
                'FAILED' => 'Gagal',
                'REFUNDED' => 'Batal',
                'PENDING' => 'Proses',
                'PAID' => 'Proses',
                'PARTIAL_SUCCESS' => 'Proses',
            ];

            $order->update([
                'buy_status'    => $map[$status] ?? 'Proses',
                'ref_id'        => $order->order_id,
                'serial_number' => $data['invoice_number'] ?? null,
                'df_message'    => $message,
                'note'          => $data['response_note'] ?? null,
            ]);

            Log::info("✅ [BOSTGAME] OrderDigiflazzSeler sukses {$order->order_id}", $data);
        } catch (\Throwable $e) {
            Log::error("⚠️ [BOSTGAME] Exception: {$e->getMessage()}");
            $order->update([
                'buy_status' => 'Gagal',
                'df_message' => 'Error BostGame: ' . $e->getMessage(),
            ]);
        }
    }

    private function processMooGold(DigiflazzSellerOrder $order): void
    {
        try {
            $settings = Setting::all()->pluck('value', 'key')->toArray();
            $partner  = $settings['moogold.partner'] ?? null;
            $secret   = $settings['moogold.secret'] ?? null;

            if (!$partner || !$secret) {
                throw new \Exception("MooGold Partner/Secret belum dikonfigurasi");
            }

            $payload = [
                "path" => "order/create_order",
                "data" => [
                    "category"   => "1",
                    "product-id" => $order->code_product,
                    "quantity"   => 1,
                    "User ID"    => $order->target,
                    "Server ID"  => $order->zone ?? "",
                ],
                "partnerOrderId" => $order->reference_number,
            ];

            $timestamp   = time();
            $jsonPayload = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            $signature = hash_hmac('SHA256', $jsonPayload . $timestamp . "order/create_order", $secret);
            $basicAuth = base64_encode("{$partner}:{$secret}");

            $headers = [
                "Content-Type"  => "application/json",
                "Authorization" => "Basic {$basicAuth}",
                "auth"          => $signature,
                "timestamp"     => $timestamp,
            ];

            Log::info("📤 [MooGold] Sending order", ["payload" => $payload]);

            $response = Http::withHeaders($headers)
                ->withBody($jsonPayload, "application/json")
                ->post("https://moogold.com/wp-json/v1/api/order/create_order");

            $res = $response->json() ?? [];

            Log::info("📥 [MooGold] Response", [
                "reference" => $order->reference_number,
                "response"  => $res,
            ]);

            $serial = $res['order_id']
                ?? ($res['data']['order_id'] ?? null);

            $msg = $res['err_message']
                ?? ($res['message'] ?? "Tidak diketahui");

            if (($res['status'] ?? null) === 'success' || $serial !== null) {

                $order->update([
                    'buy_status'    => 'Proses',
                    'serial_number' => $serial,
                    'df_message'    => $msg,
                ]);

                Log::info("✅ [MooGold] Order accepted", [
                    "reference" => $order->reference_number,
                    "serial"    => $serial
                ]);

                return;
            }

            $order->update([
                'buy_status' => 'Gagal',
                'df_message' => $msg,
            ]);

            Log::error("❌ [MooGold] Order rejected", [
                "reference" => $order->reference_number,
                "error"     => $msg
            ]);
        } catch (\Throwable $e) {

            Log::error("⚠️ [MooGold] Exception {$order->reference_number}", [
                "error" => $e->getMessage()
            ]);

            $order->update([
                'buy_status' => 'Gagal',
                'df_message' => "Exception MooGold: " . $e->getMessage(),
            ]);
        }
    }






    private function processCheckNameTransaction(DigiflazzSellerOrder $order, $gameSlug = null)
    {
        try {
            $apiCheck = new ApiCheckController();
            $cek = $apiCheck->check($order->target, $order->zone, $gameSlug)->getData(true);

            if (!isset($cek['data']['username']) || empty($cek['data']['username'])) {
                $order->update([
                    'buy_status' => 'Gagal',
                    'note'       => 'Username tidak ditemukan',
                ]);

                Log::warning("[CHECKNAME] Username tidak ditemukan", [
                    'target' => $order->target,
                    'zone'   => $order->zone,
                    'game'   => $gameSlug,
                ]);

                return;
            }

            $username = $cek['data']['username'];

            // ✅ langsung tandai sukses agar Digiflazz cepat dapat respon
            $order->update([
                'buy_status'    => 'Sukses',
                'username'      => $username,
                'serial_number' => $username,
                'note'          => 'Check name sukses',
                'df_message'    => 'Cek ID berhasil — username valid',
            ]);

            Log::info("✅ [CHECKNAME] {$order->reference_number} sukses cek username", [
                'game'     => $gameSlug,
                'target'   => $order->target,
                'zone'     => $order->zone,
                'username' => $username,
            ]);
        } catch (\Throwable $e) {
            Log::error("❌ [CHECKNAME] Exception {$order->reference_number}: " . $e->getMessage());
            $order->update([
                'buy_status' => 'Gagal',
                'note'       => 'Exception CheckName: ' . $e->getMessage(),
            ]);
        }
    }


    // ====================== RESPONSE HELPERS ======================
    private function invalidAuthResponse($request)
    {
        return response()->json([
            'data' => [
                'status'  => "0",
                'rc'      => "204",
                'message' => "INVALID AUTHENTICATION",
                'price'   => "0",
                'tr_id'   => $request->ref_id,
                'sn'      => "INVALID AUTHENTICATION",
                'balance' => "10000000"
            ]
        ]);
    }

    private function productUnavailableResponse($request)
    {
        return response()->json([
            'data' => [
                'status'  => "2",
                'rc'      => "106",
                'message' => "PRODUCT IS TEMPORARILY OUT OF SERVICE",
                'price'   => "0",
                'tr_id'   => $request->ref_id,
                'ref_id'  => $request->ref_id,
                'sn'      => "PRODUCT IS TEMPORARILY OUT OF SERVICE",
                'balance' => "1000000"
            ]
        ]);
    }

    private function incorrectDestinationResponse($request, $product)
    {
        return response()->json([
            'data' => [
                'ref_id'  => $request->ref_id,
                'status'  => "2",
                'code'    => $request->pulsa_code,
                'hp'      => $request->hp,
                'rc'      => "14",
                'message' => "INCORRECT DESTINATION NUMBER",
                'price'   => strval($product->seller_price),
                'tr_id'   => $request->ref_id,
                'sn'      => "INCORRECT DESTINATION NUMBER",
                'balance' => strval(1000000)
            ]
        ]);
    }

    private function existingOrderResponse($order, $product, $request, $price)
    {
        $status = strtolower($order->buy_status);
        if (in_array($status, ['pending', 'proses'])) {
            $statusCode = "0";
            $rc = "39";
            $message = "PENDING";
        } elseif ($status === 'sukses') {
            $statusCode = "1";
            $rc = "00";
            $message = "SUKSES";
        } else {
            $statusCode = "2";
            $rc = "06";
            $message = "GAGAL";
        }

        return response()->json([
            'data' => [
                'ref_id'  => $order->reference_number,
                'hp'      => $request->hp,
                'code'    => $request->pulsa_code,
                'price'   => (string)$price,
                'message' => $message,
                'status'  => $statusCode,
                'rc'      => $rc,
                'tr_id'   => $order->reference_number,
                'sn'      => $order->username
                    ? "{$order->username} / Order_ID: {$order->order_id}"
                    : "Order_ID: {$order->order_id}",
                'balance' => "1000000"
            ]
        ]);
    }

    private function pendingResponse($request, $price)
    {
        return response()->json([
            'data' => [
                'ref_id'  => $request->ref_id,
                'hp'      => $request->hp,
                'code'    => $request->pulsa_code,
                'price'   => (string)$price,
                'message' => "Process",
                'status'  => "0",
                'rc'      => "39",
                'tr_id'   => $request->ref_id,
                'sn'      => "Ref id: {$request->ref_id}",
                'balance' => "1000000"
            ]
        ]);
    }

    private function orderFailResponse($request, $price)
    {
        return response()->json([
            'data' => [
                'ref_id'  => $request->ref_id,
                'status'  => "2",
                'code'    => $request->pulsa_code,
                'hp'      => $request->hp,
                'price'   => (string)$price,
                'message' => "FAILED TO PROCESS ORDER",
                'balance' => "1000000",
                'tr_id'   => $request->ref_id,
                'rc'      => "07",
                'sn'      => "ORDER FAILED"
            ]
        ]);
    }

    public function sendCallbackToDigiflazzSeller($order, $product, $request, $price)
    {
        $response = $this->existingOrderResponse($order, $product, $request, $price);
        $payload = $response->getData(true)['data'];

        try {

            $wrappedPayload = ['data' => $payload];

            Log::info('📤 [DigiflazzSeller] Sending callback', $wrappedPayload);


            $res = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->withBody(
                json_encode($wrappedPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'application/json'
            )->post('https://api.digiflazz.com/v1/seller/callback');

            Log::info('✅ [DigiflazzSeller] Callback sent', [
                'status' => $res->status(),
                'body'   => $res->body(),
            ]);
        } catch (\Throwable $e) {
            Log::error('❌ [DigiflazzSeller] Failed to send callback: ' . $e->getMessage());
        }
    }



    private function mapBostMessage(string $code): string
    {
        return match ($code) {
            'API_KEY_NOT_FOUND'        => 'API key tidak valid atau tidak ditemukan.',
            'IP_NOT_WHITELISTED'       => 'IP address tidak masuk whitelist server.',
            'INSUFFICIENT_BALANCE'     => 'Saldo tidak mencukupi.',
            'INVOICE_NOT_FOUND'        => 'Nomor invoice tidak ditemukan.',
            'INVALID_USER_ID'          => 'User ID tidak ditemukan.',
            'NICKNAME_NOT_FOUND'       => 'Nickname tidak ditemukan.',
            'DUPLICATE_TRX_ID'         => 'trx_id sudah digunakan.',
            'PRODUCT_NOT_FOUND'        => 'Kode produk tidak ditemukan.',
            'PRODUCT_INACTIVE'         => 'Produk sedang tidak aktif.',
            'INVALID_CALLBACK_URL'     => 'Callback URL tidak valid.',
            'PAYMENT_METHOD_NOT_ALLOWED' => 'Metode pembayaran tidak diizinkan.',
            'SERVER_ERROR'             => 'Server BostGame sedang error.',
            default                    => 'Terjadi kesalahan tidak dikenal dari BostGame.',
        };
    }

    /**
     * =======================================================
     * 🔵 UPDATE PRODUK DIGIFLAZZ SELLER (HARGA / STATUS)
     * =======================================================
     */
    public function updateProductSeller(string $pulsaCode, ?int $price = null, ?int $status = null): array
    {
        try {
            // Minimal salah satu harus ada
            if (is_null($price) && is_null($status)) {
                return [
                    'success' => false,
                    'response' => [
                        'data' => [
                            'message' => 'Price atau Status wajib diisi.'
                        ]
                    ],
                ];
            }

            $username = $this->digiflazzUsername;
            $apiKey   = $this->digiflazzApiKey;

            if (!$username || !$apiKey) {
                return [
                    'success' => false,
                    'response' => [
                        'data' => [
                            'message' => 'API Key atau Username Seller tidak diatur.'
                        ]
                    ]
                ];
            }

            $sign = md5($username . $pulsaCode . $apiKey . 'update_product');

            $payload = [
                'username'   => $username,
                'pulsa_code' => $pulsaCode,
                'sign'       => $sign,
            ];

            if (!is_null($price)) {
                $payload['price'] = (int) $price;
            }

            if (!is_null($status)) {
                $payload['status'] = (int) $status;
            }

            $response = Http::withHeaders(['Content-Type' => 'application/json'])
                ->post('https://api.digiflazz.com/v1/seller/api/prepaid/product/update', $payload);

            $json = $response->json() ?? [];

            // ============================
            // 🔥 LOG HANYA SAAT ERROR
            // ============================
            $rc = $json['data']['rc'] ?? null;

            if ($rc !== '00') {
                Log::error('❌ [DigiflazzSeller] Update gagal', [
                    'pulsa_code' => $pulsaCode,
                    'payload'    => $payload,
                    'response'   => $json,
                ]);
            }

            return [
                'success' => $rc === '00',
                'response' => $json,
            ];
        } catch (\Throwable $e) {

            Log::error('❌ [DigiflazzSeller] Update exception', [
                'pulsa_code' => $pulsaCode,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'response' => [
                    'data' => [
                        'message' => $e->getMessage()
                    ]
                ]
            ];
        }
    }
}
