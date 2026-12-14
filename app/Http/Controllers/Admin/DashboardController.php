<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiClient;
use App\Models\Game;
use App\Models\GameLike;
use App\Models\GameVersion;
use App\Services\GameService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private GameService $games)
    {
    }

    public function index(Request $request)
    {
        $range = $this->dateRange($request, '7d');
        $today = now()->toDateString();

        $chart = $this->games->playsChart($range['from'], $range['to']);

        $stats = [
            'games'       => Game::count(),
            'live'        => Game::playable()->count(),
            'plays'       => (int) Game::sum('plays_count'),
            'likes'       => (int) Game::sum('likes_count'),
            'plays_range' => array_sum(array_column($chart, 'plays')),
            'plays_today' => array_sum($this->games->playsByClientBetween($today, $today)),
            'clients'     => ApiClient::where('is_active', true)->count(),
        ];

        // most played in the dates picked: [game_id => plays] -> games with ->range_plays
        $topPlays = $this->games->playsByGameBetween($range['from'], $range['to'], 6);
        $topGames = Game::whereIn('id', array_keys($topPlays))->get()
            ->each(fn ($g) => $g->range_plays = $topPlays[$g->id])
            ->sortByDesc('range_plays')->values();

        // most liked in the dates picked (likes still standing)
        $likes = GameLike::selectRaw('game_id, COUNT(*) as n')
            ->when($range['start'], fn ($q) => $q->where('created_at', '>=', $range['start']))
            ->where('created_at', '<=', $range['end'])
            ->groupBy('game_id')->orderByDesc('n')->limit(5)->pluck('n', 'game_id');
        $mostLiked = Game::whereIn('id', $likes->keys())->get()
            ->each(fn ($g) => $g->range_likes = (int) $likes[$g->id])
            ->sortByDesc('range_likes')->values();

        $recentUploads = GameVersion::with(['game', 'uploader'])
            ->when($range['start'], fn ($q) => $q->where('created_at', '>=', $range['start']))
            ->where('created_at', '<=', $range['end'])
            ->latest()->limit(6)->get();

        // live games whose current version never calls GameBridge.gameOver
        $noScore = Game::playable()->with('versions')->get()
            ->filter(fn ($g) => ($v = $g->liveVersion()) && !$v->has_bridge_calls)
            ->values();

        $byClient = $this->games->playsByClientBetween($range['from'], $range['to']);
        $clients  = ApiClient::orderBy('name')->get();

        return view('admin.dashboard', compact('range', 'stats', 'chart', 'topGames', 'mostLiked', 'recentUploads', 'noScore', 'byClient', 'clients'));
    }
}
