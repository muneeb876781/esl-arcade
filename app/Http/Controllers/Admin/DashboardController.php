<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiClient;
use App\Models\Game;
use App\Models\GameVersion;
use App\Services\GameService;

class DashboardController extends Controller
{
    public function __construct(private GameService $games)
    {
    }

    public function index()
    {
        $chart = $this->games->playsPerDay(14);

        $stats = [
            'games'      => Game::count(),
            'live'       => Game::playable()->count(),
            'plays'      => (int) Game::sum('plays_count'),
            'likes'      => (int) Game::sum('likes_count'),
            'plays_today'=> (int) end($chart),
            'plays_7d'   => array_sum(array_slice($chart, -7)),
            'clients'    => ApiClient::where('is_active', true)->count(),
        ];

        $topGames = Game::orderByDesc('plays_count')->limit(6)->get();

        $mostLiked = Game::where('likes_count', '>', 0)->orderByDesc('likes_count')->limit(5)->get();

        $recentUploads = GameVersion::with(['game', 'uploader'])->latest()->limit(6)->get();

        // live games whose current version never calls GameBridge.gameOver
        $noScore = Game::playable()->with('versions')->get()
            ->filter(fn ($g) => ($v = $g->liveVersion()) && !$v->has_bridge_calls)
            ->values();

        $byClient = $this->games->playsByClient(7);
        $clients  = ApiClient::orderBy('name')->get();

        return view('admin.dashboard', compact('stats', 'chart', 'topGames', 'mostLiked', 'recentUploads', 'noScore', 'byClient', 'clients'));
    }
}
