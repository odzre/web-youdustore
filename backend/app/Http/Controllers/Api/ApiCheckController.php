<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Setting;

class ApiCheckController extends Controller
{
    protected $apiKey  = "oX7K3iyMOutx45m0zrFnUVAJgGNd2h6fRqpEBwlTsv1Z9aQcDPbYWCkHejL8";
    protected $baseUrl = "https://api-cek.nvdstore.com/api/v1/check-game";

    protected $gameMap = [
        'mobile-legends'   => 'Mobile Legends',
        'free-fire'        => 'Free Fire',
        'pubg-mobile'      => 'PUBG Mobile',
        'genshin-impact'   => 'Genshin Impact',
        'honkai-star-rail' => 'Honkai Star Rail',
        'blood-strike'     => 'Blood Strike',
        'pln'              => 'PLN',
    ];

    /**
     * ===============================
     *  ✔ Cek Game (TIDAK DIUBAH)
     * ===============================
     */
    public function check($user_id = null, $zone_id = null, $game = null)
    {
        $gameName = $this->gameMap[$game] ?? ucwords(str_replace('-', ' ', $game));

        $params = [
            'api_key' => $this->apiKey,
            'game'    => $gameName,
            'user_id' => $user_id,
            'zone_id' => $zone_id,
        ];

        Log::info('[ApiCheckController] Request Params', $params);

        $result = $this->connect($params);

        Log::info('[ApiCheckController] Provider Response', (array)$result);

        if (isset($result['code']) && (int)$result['code'] === 200) {
            return response()->json([
                'status' => ['code' => 200],
                'data'   => ['username' => $result['result']['username'] ?? null],
            ]);
        }

        return response()->json([
            'status' => ['code' => $result['code'] ?? 400],
            'data'   => [
                'username' => null,
                'msg'      => $result['message'] ?? 'Username tidak ditemukan',
            ],
        ]);
    }


    public function checkPln($customer_no)
    {
        if (!$customer_no) {
            return response()->json([
                'status' => ['code' => 400],
                'data'   => ['msg' => 'Nomor pelanggan wajib diisi'],
            ]);
        }

        // 🔐 API Digiflazz diambil dari Setting → sesuai permintaan
        $dfUser = Setting::where('key', 'digi.username')->value('value');
        $dfKey  = Setting::where('key', 'digi.apikey')->value('value');

        if (!$dfUser || !$dfKey) {
            return response()->json([
                'status' => ['code' => 500],
                'data'   => ['msg' => 'API Digiflazz belum dikonfigurasi di Settings'],
            ]);
        }

        // Signature Digiflazz PLN
        $sign = md5($dfUser . $dfKey . $customer_no);

        $payload = [
            'username'     => $dfUser,
            'customer_no'  => $customer_no,
            'sign'         => $sign,
        ];

        Log::info('[checkPln] Request PLN', $payload);

        try {
            $response = Http::timeout(10)
                ->post("https://api.digiflazz.com/v1/inquiry-pln", $payload);

            $json = $response->json();
            //  Log::info('[checkPln] Response PLN', (array) $json);

            if (!isset($json['data'])) {
                return response()->json([
                    'status' => ['code' => 400],
                    'data'   => ['msg' => 'Data PLN tidak ditemukan'],
                ]);
            }

            return response()->json([
                'status' => ['code' => 200],
                'data'   => [
                    'message'       => $json['data']['message'] ?? null,
                    'status'        => $json['data']['status'] ?? null,
                    'rc'            => $json['data']['rc'] ?? null,
                    'customer_no'   => $json['data']['customer_no'] ?? null,
                    'meter_no'      => $json['data']['meter_no'] ?? null,
                    'subscriber_id' => $json['data']['subscriber_id'] ?? null,
                    'name'          => $json['data']['name'] ?? null,
                    'segment_power' => $json['data']['segment_power'] ?? null,
                ],
            ]);
        } catch (\Throwable $e) {
            // Log::error('[checkPln] PLN Error', ['message' => $e->getMessage()]);

            return response()->json([
                'status' => ['code' => 500],
                'data'   => ['msg' => 'Koneksi gagal: ' . $e->getMessage()],
            ]);
        }
    }

    /**
     * Koneksi ke API game (TIDAK DIUBAH)
     */
    private function connect(array $data = [])
    {
        try {
            $response = Http::timeout(10)
                ->asForm()
                ->post($this->baseUrl, $data);

            return $response->json() ?? [
                'code'    => 500,
                'message' => 'Invalid JSON response',
            ];
        } catch (\Exception $e) {
            Log::error('[ApiCheckController] Connection failed', ['error' => $e->getMessage()]);
            return [
                'code'    => 500,
                'message' => $e->getMessage(),
            ];
        }
    }
}
