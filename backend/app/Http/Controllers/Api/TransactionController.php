<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $userId = Auth::id();

        $transactions = Order::where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'status' => 'success',
            'data'   => $transactions,
        ]);
    }

    public function transactionSummary()
    {
        $userId = Auth::id();
        $today  = Carbon::today();

        $total   = Order::where('user_id', $userId)->whereDate('created_at', $today)->count();
        $pending = Order::where('user_id', $userId)->where('buy_status', 'Pending')->whereDate('created_at', $today)->count();
        $proses  = Order::where('user_id', $userId)->where('buy_status', 'Proses')->whereDate('created_at', $today)->count();
        $sukses  = Order::where('user_id', $userId)->where('buy_status', 'Sukses')->whereDate('created_at', $today)->count();
        $gagal   = Order::where('user_id', $userId)->where('buy_status', 'Gagal')->whereDate('created_at', $today)->count();

        return response()->json([
            'status' => 'success',
            'data'   => [
                'total'   => $total,
                'pending' => $pending,
                'proses'  => $proses,
                'sukses'  => $sukses,
                'gagal'   => $gagal,
            ],
        ]);
    }
}
