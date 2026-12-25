<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\Game;
use App\Models\DigiflazzSellerOrder;
use Carbon\Carbon;

class InvoiceController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | GAME CACHE (ANTI N+1 QUERY)
    |--------------------------------------------------------------------------
    */
    private array $gameCache = [];

    private function findGame($title)
    {
        $key = strtolower(trim($title));

        if (!isset($this->gameCache[$key])) {
            $this->gameCache[$key] = Game::whereRaw(
                'LOWER(title)=?',
                [$key]
            )->first();
        }

        return $this->gameCache[$key];
    }

    /*
    |--------------------------------------------------------------------------
    | SEARCH BY ORDER ID
    |--------------------------------------------------------------------------
    */
    public function search(Request $request)
    {
        $orderId = $request->query('order_id');

        if (!$orderId) {
            return response()->json([
                'success' => false,
                'message' => 'Nomor invoice tidak boleh kosong.',
            ], 400);
        }

        $transaction = Order::where('order_id', $orderId)->first()
            ?? DigiflazzSellerOrder::where('order_id', $orderId)->first();

        if (!$transaction) {
            return response()->json([
                'success' => false,
                'message' => 'Invoice tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $transaction,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | SEARCH BY WHATSAPP
    |--------------------------------------------------------------------------
    */
    public function searchByWhatsapp(Request $request)
    {
        $whatsapp = $request->query('whatsapp');

        if (!$whatsapp) {
            return response()->json([
                'success' => false,
                'message' => 'Nomor WhatsApp tidak boleh kosong.',
            ], 400);
        }

        $orders = Order::where('whatsapp', $whatsapp)->get();

        if ($orders->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Data order tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $orders,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | REALTIME TRANSACTION (HALAMAN INVOICE)
    |--------------------------------------------------------------------------
    */
    public function realtimeTransaction()
    {
        $show = setting('general.show_last_transactions', 1);

        if ((int)$show === 0) {
            return response()->json([
                'success' => true,
                'data' => [],
            ]);
        }

        $orders = Order::latest()->take(10)->get()
            ->map(fn($item) => [
                'order_id'    => $this->maskOrderId($item->order_id),
                'total_price' => $this->maskPrice($item->total_price),
                'whatsapp'    => $this->maskWhatsapp($item->whatsapp),
                'buy_status'  => $item->buy_status,
                'updated_at'  => $item->updated_at,
            ]);

        $digiseller = DigiflazzSellerOrder::latest()->take(10)->get()
            ->map(fn($item) => [
                'order_id'    => $this->maskOrderId($item->order_id),
                'total_price' => $this->maskPrice($item->price),
                'whatsapp'    => $this->randomMaskedWhatsapp(),
                'buy_status'  => $item->buy_status,
                'updated_at'  => $item->updated_at,
            ]);

        $merged = $orders
            ->merge($digiseller)
            ->sortByDesc('updated_at')
            ->take(10)
            ->map(function ($item) {
                $item['updated_at'] =
                    $item['updated_at']->format('d-m-Y, H.i.s');
                return $item;
            })
            ->values();

        return response()->json([
            'success' => true,
            'data' => $merged,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | ⭐ SOCIAL PROOF (TERPISAH TOTAL)
    |--------------------------------------------------------------------------
    */
    public function socialProof()
    {
        $enabled = (bool) setting('social_proof.enabled', true);
        $limit   = (int) setting('social_proof.limit', 10);
        $delay   = (int) setting('social_proof.delay', 6);
        $days    = (int) setting('social_proof.days_range', 0);

        if (!$enabled) {
            return response()->json([
                'success' => true,
                'toast' => [],
                'social_proof' => [
                    'enabled' => false,
                    'delay' => $delay,
                    'limit' => $limit,
                ],
                'general' => [
                    'title' => setting('general.title') // 🔥 ini kunci
                ]
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | RANGE FILTER (days_range)
        | 0 = hari ini
        | 1 = kemarin + hari ini
        |--------------------------------------------------------------------------
        */
        $startDate = now()
            ->subDays($days)
            ->startOfDay();

        /*
        |--------------------------------------------------------------------------
        | ORDER NORMAL
        |--------------------------------------------------------------------------
        */
        $orders = Order::where('updated_at', '>=', $startDate)
            ->latest()
            ->take($limit)
            ->get()
            ->map(function ($item) {

                $game = $this->findGame($item->games);

                return [
                    'order_id' => $this->maskOrderId($item->order_id),
                    'whatsapp' => $this->maskWhatsapp($item->whatsapp),
                    'product'  => $item->product,
                    'game'     => $item->games,
                    'image'    => $game?->image
                        ? asset('storage/' . $game->image)
                        : null,
                    'buy_status' => $item->buy_status,
                    'updated_at_raw' => $item->updated_at,
                    'time_ago' => $this->timeAgoRounded($item->updated_at),
                ];
            });

        /*
        |--------------------------------------------------------------------------
        | DIGIFLAZZ SELLER
        |--------------------------------------------------------------------------
        */
        $digiseller = DigiflazzSellerOrder::where('updated_at', '>=', $startDate)
            ->latest()
            ->take($limit)
            ->get()
            ->map(function ($item) {

                $game = $this->findGame($item->game);

                return [
                    'order_id' => $this->maskOrderId($item->order_id),
                    'whatsapp' => $this->randomMaskedWhatsapp(),
                    'product'  => $item->product,
                    'game'     => $item->game,
                    'image'    => $game?->image
                        ? asset('storage/' . $game->image)
                        : null,
                    'buy_status' => $item->buy_status,
                    'updated_at_raw' => $item->updated_at,
                    'time_ago' => $this->timeAgoRounded($item->updated_at),
                ];
            });

        /*
        |--------------------------------------------------------------------------
        | MERGE + SUCCESS ONLY
        |--------------------------------------------------------------------------
        */
        $toast = $orders
            ->merge($digiseller)
            ->sortByDesc('updated_at_raw')
            ->where('buy_status', 'Sukses')
            ->take($limit)
            ->values()
            ->map(function ($item) {
                unset($item['updated_at_raw']);
                return $item;
            });

        return response()->json([
            'success' => true,
            'toast' => $toast,
            'social_proof' => [
                'enabled' => $enabled,
                'delay' => $delay,
                'limit' => $limit,
            ],
            'general' => [
                'title' => setting('general.title')
            ]
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | HELPERS
    |--------------------------------------------------------------------------
    */
    private function maskOrderId($id)
    {
        return substr($id, 0, 3)
            . str_repeat('x', max(strlen($id) - 6, 0))
            . substr($id, -3);
    }

    private function maskWhatsapp($whatsapp)
    {
        if (!$whatsapp) return 'xxxxx';

        return str_repeat('*', max(strlen($whatsapp) - 3, 0))
            . substr($whatsapp, -3);
    }

    private function randomMaskedWhatsapp()
    {
        $lastDigits = str_pad(rand(0, 999), 3, '0', STR_PAD_LEFT);
        return str_repeat('*', 9) . $lastDigits;
    }

    private function maskPrice($price)
    {
        $str = (string)$price;
        $len = strlen($str);

        if ($len < 5) {
            return substr($str, 0, 1) . str_repeat('x', $len - 1);
        }

        return substr($str, 0, 2) . str_repeat('x', $len - 2);
    }

    /*
    |--------------------------------------------------------------------------
    | TIME AGO (ROUNDED)
    |--------------------------------------------------------------------------
    */
    private function timeAgoRounded($date)
    {
        $date = Carbon::parse($date);
        $seconds = abs($date->diffInSeconds(now(), false));

        if ($seconds <= 30) {
            return "Baru saja";
        }

        if ($seconds < 90) {
            return "1 menit yang lalu";
        }

        if ($seconds < 3600) {
            $minutes = round($seconds / 60);
            return "{$minutes} menit yang lalu";
        }

        if ($seconds < 86400) {
            $hours = round($seconds / 3600);
            return "{$hours} jam yang lalu";
        }

        $days = round($seconds / 86400);
        return "{$days} hari yang lalu";
    }
}
