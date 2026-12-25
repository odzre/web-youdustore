<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Promo;
use Illuminate\Support\Carbon;

class PopUpPromoController extends Controller
{
    public function index()
    {
        $now = Carbon::now();

        $promo = Promo::query()
            ->where('is_active', true)
            ->where(function ($query) use ($now) {
                $query->whereNull('start_at')
                    ->orWhere('start_at', '<=', $now);
            })
            ->where(function ($query) use ($now) {
                $query->whereNull('end_at')
                    ->orWhere('end_at', '>=', $now);
            })
            ->latest('start_at')
            ->first();

        // ✅ jika tidak ada promo aktif
        if (!$promo) {
            return response()->json([
                'success' => true,
                'promo' => null,
            ]);
        }

        // ✅ format response khusus frontend
        return response()->json([
            'success' => true,
            'promo' => [
                'id' => $promo->id,
                'title' => $promo->title,
                'description' => $promo->description, // RichEditor HTML
                'link' => $promo->link,
                'image_url' => $promo->image_url
                    ? asset("storage/{$promo->image_url}")
                    : null,

                // penting untuk JS Date()
                'start_at' => optional($promo->start_at)->toISOString(),
                'end_at' => optional($promo->end_at)->toISOString(),

                'is_active' => (bool) $promo->is_active,
            ],
        ]);
    }
}
