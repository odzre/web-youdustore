<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Game;
use App\Models\Product;

class PriceListController extends Controller
{
    public function index()
    {
        $games = Game::where('status', 1)->orderBy('sort')->orderBy('id')->get();

        // Kumpulkan semua brand dari semua game
        $allBrands = [];
        foreach ($games as $game) {
            foreach (($game->brands ?? []) as $brand) {
                $allBrands[] = $brand;
            }
        }
        $allBrands = array_unique($allBrands);

        // Ambil semua produk yang brand-nya terdaftar di game manapun (1x query)
        $allProducts = !empty($allBrands)
            ? Product::whereIn('brand', $allBrands)
                ->select(
                    'id',
                    'title',
                    'brand',
                    'type',
                    'provider',
                    'selling_price',
                    'selling_price_gold',
                    'selling_price_platinum',
                    'selling_price_reseller',
                    'selling_price_guest',
                    'selling_price_seller',
                    'status'
                )
                ->orderBy('selling_price', 'asc')
                ->get()
            : collect();

        // Iterasi per game, assign produk sesuai brands + vendors + types
        $assignedIds = [];

        // Game dengan vendors spesifik diproses duluan
        $sortedGames = $games->sortBy(function ($game) {
            return empty($game->vendors) ? 1 : 0;
        });

        $data = collect();

        foreach ($sortedGames as $game) {
            $brands = $game->brands ?? [];
            if (empty($brands)) continue;

            $vendors = array_map('strtolower', $game->vendors ?? []);
            $types   = $game->types ?? [];

            $gameProducts = collect();

            foreach ($allProducts as $product) {
                if (in_array($product->id, $assignedIds)) continue;
                if (!in_array($product->brand, $brands)) continue;

                // Filter vendor
                if (!empty($vendors) && !in_array(strtolower($product->provider ?? ''), $vendors)) {
                    continue;
                }

                // Filter type (hanya untuk Digiflazz, karena hanya Digiflazz yang pakai custom type)
                if (!empty($types) && strtolower($product->provider ?? '') === 'digiflazz' && !in_array($product->type, $types)) {
                    continue;
                }

                $assignedIds[] = $product->id;

                $gameProducts->push([
                    'id' => $product->id,
                    'title' => $product->title,
                    'selling_price' => $product->selling_price,
                    'selling_price_gold' => $product->selling_price_gold,
                    'selling_price_platinum' => $product->selling_price_platinum,
                    'selling_price_reseller' => $product->selling_price_reseller,
                    'selling_price_guest' => $product->selling_price_guest,
                    'selling_price_seller' => $product->selling_price_seller ?? $product->selling_price_reseller,
                    'status' => $product->status,
                ]);
            }

            if ($gameProducts->isNotEmpty()) {
                $data->push([
                    'id' => $game->id,
                    'game_name' => $game->title,
                    'image' => $game->image
                        ? asset('storage/' . $game->image)
                        : asset('images/game-placeholder.webp'),
                    'products' => $gameProducts,
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'data' => $data->values()
        ]);
    }
}

