<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use App\Models\Order;
use Carbon\Carbon;

class LeaderboardController extends Controller
{
    public function index()

    {
        $show = setting('general.show_leaderboard', 1);

        if ((int) $show === 0) {
            return response()->json([
                'status' => 'success',
                'data'   => [
                    'harian'   => [],
                    'mingguan' => [],
                    'bulanan'  => [],
                ],
            ]);
        }

        $today = Carbon::today();
        $startOfWeek = Carbon::now()->startOfWeek();
        $startOfMonth = Carbon::now()->startOfMonth();

        $harian = Order::select('user_id', DB::raw('SUM(total_price) as total'))
            ->where('buy_status', 'Sukses')
            ->whereDate('created_at', $today)
            ->groupBy('user_id')
            ->orderByDesc('total')
            ->take(10)
            ->with('user:id,name')
            ->get()
            ->map(fn($item) => [
                'user' => $item->user->name ?? $item->whatsapp ?? 'Guest',
                'total' => (int) $item->total,
            ]);

        $mingguan = Order::select('user_id', DB::raw('SUM(total_price) as total'))
            ->where('buy_status', 'Sukses')
            ->whereBetween('created_at', [$startOfWeek, now()])
            ->groupBy('user_id')
            ->orderByDesc('total')
            ->take(10)
            ->with('user:id,name')
            ->get()
            ->map(fn($item) => [
                'user' => $item->user->name ?? $item->whatsapp ?? 'Guest',
                'total' => (int) $item->total,
            ]);

        $bulanan = Order::select('user_id', DB::raw('SUM(total_price) as total'))
            ->where('buy_status', 'Sukses')
            ->whereBetween('created_at', [$startOfMonth, now()])
            ->groupBy('user_id')
            ->orderByDesc('total')
            ->take(10)
            ->with('user:id,name')
            ->get()
            ->map(fn($item) => [
                'user' => $item->user->name ?? $item->whatsapp ?? 'Guest',
                'total' => (int) $item->total,
            ]);

        return response()->json([
            'status' => 'success',
            'data' => [
                'harian' => $harian,
                'mingguan' => $mingguan,
                'bulanan' => $bulanan,
            ],
        ]);
    }
}
