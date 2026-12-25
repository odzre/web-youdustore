<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Game;
use Illuminate\Http\Request;

class GameController extends Controller
{
    public function index()
    {
        $games = Game::with('category')->orderBy('sort', 'asc')->orderBy('title', 'asc')->get();
        $populerGames = Game::where('populer', true)->orderBy('sort', 'asc')->orderBy('title', 'asc')->get();

        foreach ($games as $game) {
            $game->image = $game->image ? asset("storage/{$game->image}") : null;
            $game->banner = $game->banner ? asset("storage/{$game->banner}") : null;
            $game->logo = $game->logo ? asset("storage/{$game->logo}") : null;
            $game->character = $game->character ? asset("storage/{$game->character}") : null;
        }

        foreach ($populerGames as $game) {
            $game->image = $game->image ? asset("storage/{$game->image}") : null;
            $game->banner = $game->banner ? asset("storage/{$game->banner}") : null;
            $game->logo = $game->logo ? asset("storage/{$game->logo}") : null;
            $game->character = $game->character ? asset("storage/{$game->character}") : null;
        }

        return response()->json([
            'success' => true,
            'games' => $games,
            'populerGames' => $populerGames,
        ]);
    }

    public function search(Request $request)
    {
        $query = $request->input('search');

        // ✅ kalau kosong → langsung kosong (tidak kirim populer lagi)
        if (!$query) {
            return response()->json([
                'games' => []
            ]);
        }

        $games = Game::where('title', 'LIKE', "%{$query}%")
            ->take(10)
            ->get();

        foreach ($games as $game) {
            $game->image = $game->image ? asset("storage/{$game->image}") : null;
            $game->banner = $game->banner ? asset("storage/{$game->banner}") : null;
            $game->logo = $game->logo ? asset("storage/{$game->logo}") : null;
            $game->character = $game->character ? asset("storage/{$game->character}") : null;
        }

        return response()->json([
            'games' => $games
        ]);
    }
}
