<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Support\Carbon;

class PromoController extends Controller
{
    public function index()
    {
        $products = Product::whereHas('activePromotion', function ($q) {
            $q->where('is_active', true)
                ->where('show_in_home', true) // 🔥 filter utama
                ->where('start_at', '<=', now())
                ->where('end_at', '>=', now());
        })
            ->with([
                'activePromotion' => function ($q) {
                    $q->where('is_active', true)
                        ->where('show_in_home', true)
                        ->where('start_at', '<=', now())
                        ->where('end_at', '>=', now());
                },
                'gameByBrand'
            ])
            ->get()
            ->map(function ($product) {
                $promo = $product->activePromotion;
                $game = $product->gameByBrand;

                return [
                    'id' => $product->id,
                    'code' => $product->code,
                    'images' => $product->images ? asset('storage/' . $product->images) : null,
                    'title' => $product->title,
                    'brand' => $product->brand,
                    'logo' => $product->logo ? asset('storage/' . $product->logo->image) : null,
                    'type' => $product->type,
                    'category' => $product->category,
                    'selling_price' => $product->selling_price,
                    'selling_price_gold' => $product->selling_price_gold,
                    'selling_price_platinum' => $product->selling_price_platinum,
                    'promo_price' => $promo->promo_price ?? $product->promo_price,
                    'is_promo' => (bool) $promo,
                    'description' => $product->description,
                    'status' => $product->status,

                    // 🔥 penting untuk frontend
                    'show_in_home' => $promo?->show_in_home,

                    'end_at' => $promo?->end_at
                        ? Carbon::parse($promo->end_at)
                        ->setTimezone('Asia/Jakarta')
                        ->toIso8601String()
                        : null,

                    'game_slug' => $game?->slug,
                    'game_image' => $game?->image ? asset("storage/{$game->image}") : null,
                    'stock' => $promo?->stock,
                    'stock_usage' => $promo?->stock_usage,
                ];
            });

        return response()->json([
            'success' => true,
            'products' => $products,
        ]);
    }
}
