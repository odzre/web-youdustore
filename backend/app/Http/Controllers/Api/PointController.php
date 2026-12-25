<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PointLog;
use App\Models\Setting;
use App\Services\PointService;
use Illuminate\Http\Request;

class PointController extends Controller
{
    /**
     * GET /api/points - Riwayat point (earn & redeem)
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $logs = PointLog::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data'    => $logs,
        ]);
    }

    /**
     * GET /api/points/balance - Saldo point + config
     */
    public function balance(Request $request)
    {
        $user = $request->user();

        $enabled       = filter_var(Setting::getSetting('point.enabled', false), FILTER_VALIDATE_BOOLEAN);
        $valuePerPoint = (float) Setting::getSetting('point.value_per_point', 1);
        $minRedeem     = (int) Setting::getSetting('point.min_redeem', 100);
        $minTransaction = (int) Setting::getSetting('point.min_transaction', 1000);

        return response()->json([
            'success' => true,
            'data'    => [
                'points'          => (int) $user->points,
                'estimated_value' => (int) ceil($user->points * $valuePerPoint),
                'enabled'         => $enabled,
                'value_per_point' => $valuePerPoint,
                'min_redeem'      => $minRedeem,
                'min_transaction' => $minTransaction,
            ],
        ]);
    }

    /**
     * POST /api/points/redeem - Tukar point ke saldo
     */
    public function redeem(Request $request)
    {
        $request->validate([
            'amount' => 'required|integer|min:1',
        ]);

        $user   = $request->user();
        $amount = (int) $request->input('amount');

        $result = app(PointService::class)->redeemPoints($user, $amount);

        return response()->json($result, $result['success'] ? 200 : 400);
    }
}
