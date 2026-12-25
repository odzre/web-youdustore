<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AccountPreValidateController extends Controller
{
    protected $apiKey  = "ai405GB6onFRH9QelXUgVjkus8LNPWm3rKSTOzdEMJbwvxDI12qCc7ftYyZh";
    protected $baseUrl = "https://api-cek.nvdstore.com/api/v1/check-game";

    protected $productMap = [
        'ML' => [
            'name' => 'Mobile Legends Region',
            'zone' => true,
        ],
        'FF' => [
            'name' => 'Free Fire',
            'zone' => false,
        ],
        'AG' => [
            'name' => 'Aether Gazer',
            'zone' => false,
        ],
        'AOV' => [
            'name' => 'Arena Of Valor',
            'zone' => false,
        ],
        'MCGG' => [
            'name' => 'Magic Chess',
            'zone' => false,
        ],
        'HOK' => [
            'name' => 'Honor of Kings',
            'zone' => false,
        ],
        'COD' => [
            'name' => 'Call Of Duty',
            'zone' => false,
        ],
        'GI' => [
            'name' => 'Genshin Impact',
            'zone' => false,
        ],
        'HI' => [
            'name' => 'Honkai Impact 3rd',
            'zone' => false,
        ],
        'HSR' => [
            'name' => 'Honkai Star Rail',
            'zone' => false,
        ],
        'LA' => [
            'name' => 'LifeAfter',
            'zone' => false,
        ],
        'LAD' => [
            'name' => 'Love and Deepspace',
            'zone' => false,
        ],
        'PB' => [
            'name' => 'Point Blank',
            'zone' => false,
        ],
        'PUBGM' => [
            'name' => 'PUBG Mobile',
            'zone' => false,
        ],
        'BS' => [
            'name' => 'Blood Strike',
            'zone' => false,
        ],

        'MLBB_FIRST' => [
            'name' => 'MLBB FirstTopup',
            'zone' => true,
        ],
        'ZZZ' => [
            'name' => 'Zenless Zone Zero',
            'zone' => true,
        ],
    ];

    public function handle(Request $request)
    {
        $productCode = strtoupper($request->input('product_code'));
        $userId      = $request->input('user_id');
        $zoneId      = $request->input('zone_id');

        if (!$productCode || !$userId) {
            return $this->error('Parameter tidak lengkap');
        }

        if (!isset($this->productMap[$productCode])) {
            return $this->error('Product tidak valid');
        }

        $config = $this->productMap[$productCode];

        if (($config['zone'] ?? false) && !$zoneId) {
            return $this->error('Zone ID wajib diisi');
        }

        // 🔥 HIT API UTAMA
        $params = [
            'api_key' => $this->apiKey,
            'game'    => $config['name'],
            'user_id' => $userId,
            'zone_id' => $zoneId,
        ];

        $result = $this->connect($params);
        $author = $result['author'] ?? null;

        if (($result['status'] ?? '') !== 'success') {
            return $this->error(
                $result['message'] ?? 'Akun tidak ditemukan',
                400,
                $author
            );
        }

        $data = $this->transformResponse($productCode, $config, $result);

        if (!$data['account']['nickname']) {
            return $this->error('Nickname tidak ditemukan', 400, $author);
        }

        return $this->success($data, $author);
    }

    private function connect($params)
    {
        try {
            $res = Http::asForm()->post($this->baseUrl, $params);
            return $res->json();
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'code' => 500,
                'message' => $e->getMessage(),
                'author' => null
            ];
        }
    }

    private function transformResponse($productCode, $config, $result)
    {
        $res = $result['result'] ?? [];

        $topups = collect($res['firstTopup'] ?? [])
            ->values()
            ->toArray();

        return [
            'product' => [
                'name' => $config['name'],
                'code' => $productCode,
            ],
            'account' => [
                'nickname' => $res['username'] ?? null,
                'region'   => $res['region'] ?? null,
            ],
            'topup_options' => $topups,
            'is_first_topup_available' => collect($topups)->contains('available', true),
        ];
    }

    private function success($data, $author = null)
    {
        return response()->json([
            'author' => $author,
            'code' => 200,
            'status' => 'success',
            'result' => $data
        ]);
    }

    private function error($message, $code = 400, $author = null)
    {
        return response()->json([
            'author' => $author,
            'code' => $code,
            'status' => 'error',
            'message' => $message,
            'result' => null
        ]);
    }
}
