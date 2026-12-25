<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AccountPreValidateV2Controller extends Controller
{
    protected $baseUrl = "https://account-pre-validate.vercel.app/api";

    // =============================
    // 🎮 LIST GAME
    // =============================
    public function gameList()
    {
        try {
            $res = Http::timeout(5)->retry(2, 100)
                ->get($this->baseUrl);

            if (!$res->successful()) {
                return $this->error('API tidak merespon dengan benar');
            }

            $json = $res->json();

            if (!$json || !isset($json['data'])) {
                return $this->error('Gagal ambil list game');
            }

            return response()->json([
                'code' => 200,
                'status' => 'success',
                'result' => $json['data']
            ]);
        } catch (\Exception $e) {
            return $this->error('Gagal mengambil data game', 500);
        }
    }

    public function getZones(Request $request)
    {
        $slug = $request->input('slug');

        if (!$slug) {
            return $this->error('Parameter slug wajib diisi');
        }

        $url = $this->baseUrl . "/game/get-zone/" . $slug;

        try {
            $res = Http::timeout(5)->retry(2, 100)
                ->get($url);

            if (!$res->successful()) {
                return $this->error('API tidak merespon dengan benar');
            }

            $json = $res->json();

            if (!($json['status'] ?? false) || empty($json['data'])) {
                return $this->error(
                    $json['message'] ?? 'Zone tidak ditemukan'
                );
            }

            return response()->json([
                'code'    => 200,
                'status'  => 'success',
                'message' => $json['message'] ?? null,
                'result'  => $json['data']
            ]);
        } catch (\Exception $e) {
            return $this->error('Gagal menghubungi server', 500);
        }
    }

    // =============================
    // 🔥 VALIDATE ACCOUNT (DYNAMIC)
    // =============================
    public function handle(Request $request)
    {
        $slug   = $request->input('slug');
        $userId = $request->input('user_id');
        $server = $request->input('server');

        if (!$slug || !$userId) {
            return $this->error('Parameter tidak lengkap');
        }

        $url = $this->baseUrl . "/game/" . $slug;

        $query = [
            'id' => $userId,
        ];

        // optional zone/server
        if (!empty($server)) {
            $query['zone'] = $server;
        }

        try {
            $res = Http::timeout(5)->retry(2, 100)
                ->get($url, $query);

            if (!$res->successful()) {
                return $this->error('API tidak merespon dengan benar');
            }

            $json = $res->json();

            // validasi minimal
            if (
                ($json['code'] ?? 500) !== 200 ||
                empty($json['data'])
            ) {
                return $this->error(
                    $json['message'] ?? 'Akun tidak ditemukan'
                );
            }

            // 🔥 RETURN SESUAI GAME (NO TRANSFORM)
            return response()->json([
                'code'    => 200,
                'status'  => 'success',
                'message' => $json['message'] ?? null,
                'result'  => $json['data']
            ]);
        } catch (\Exception $e) {
            return $this->error('Gagal menghubungi server', 500);
        }
    }

    // =============================
    // ❌ ERROR RESPONSE
    // =============================
    private function error($message, $code = 400)
    {
        return response()->json([
            'code'    => $code,
            'status'  => 'error',
            'message' => $message,
            'result'  => null
        ]);
    }
}
