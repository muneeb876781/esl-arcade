<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Services\GameService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ArcadeController extends Controller
{
    public function __construct(private GameService $games)
    {
    }

    // GET /  -> arcade home
    public function home(Request $request)
    {
        $sort     = in_array($request->sort, ['popular', 'new', 'liked'], true) ? $request->sort : 'popular';
        $category = $request->filled('category') ? $request->category : null;
        $search   = trim((string) $request->q);

        $query = Game::playable()
            ->when($category, fn ($q) => $q->where('category', $category));

        if ($sort === 'new') {
            $query->orderByDesc('created_at');
        } elseif ($sort === 'liked') {
            $query->orderByDesc('likes_count')->orderByDesc('plays_count');
        } else {
            $query->orderBy('sort_order')->orderByDesc('plays_count');
        }

        $games = $query->get();

        if ($search !== '') {
            $games = $this->games->searchGames($games, $search);   // forgiving: typos, partial names
        }

        // sections under the hero (home page only): top charts, new games, one row per category
        $topCharts = collect();
        $newest    = collect();
        $shelves   = collect();

        if (!$category && $search === '') {
            $byPlays   = Game::playable()->orderByDesc('plays_count')->get();
            $topCharts = $byPlays->take(9);
            $newest    = $byPlays->sortByDesc('created_at')->take(12)->values();
            $shelves   = $byPlays->filter(fn ($g) => $g->category)
                ->groupBy('category')
                ->filter(fn ($list) => $list->count() >= 3)
                ->sortByDesc(fn ($list) => $list->sum('plays_count'))
                ->map(fn ($list) => $list->take(14)->values());
        }

        // hero: a featured game, otherwise the most played one
        $featured = Game::playable()->where('is_featured', true)->orderBy('sort_order')->first()
            ?? Game::playable()->orderByDesc('plays_count')->first();

        // hero collage: featured game (big tile) + up to 8 more, games with pictures first
        $collage   = collect();
        $trending  = collect();
        $spotlight = collect();

        if ($featured) {
            $others = Game::playable()
                ->where('id', '!=', $featured->id)
                ->orderByRaw('thumbnail is null')
                ->orderByDesc('plays_count')
                ->limit(8)
                ->get();

            $collage = collect([$featured])->merge($others);

            $trending = Game::playable()
                ->where('id', '!=', $featured->id)
                ->orderByDesc('plays_count')
                ->limit(3)
                ->get();

            // banner under the collage: featured games first, games with a banner picture first
            $spotlight = Game::playable()
                ->where('id', '!=', $featured->id)
                ->orderByDesc('is_featured')
                ->orderByRaw('banner is null')
                ->orderByRaw('thumbnail is null')
                ->orderBy('sort_order')
                ->orderByDesc('plays_count')
                ->limit(5)
                ->get();
        }

        return view('arcade.home', [
            'games'      => $games,
            'featured'   => $featured,
            'collage'    => $collage,
            'trending'   => $trending,
            'spotlight'  => $spotlight,
            'topCharts'  => $topCharts,
            'newest'     => $newest,
            'shelves'    => $shelves,
            'categories' => $this->categories(),
            'sort'       => $sort,
            'category'   => $category,
            'search'     => $search,
        ]);
    }

    // GET /search/suggest?q=  -> up to 6 games for the search box dropdown
    public function suggest(Request $request)
    {
        $search = trim((string) $request->q);
        if (mb_strlen($search) < 2) {
            return response()->json(['success' => true, 'games' => []]);
        }

        $games = $this->games->searchGames(Game::playable()->orderByDesc('plays_count')->get(), $search)->take(6);

        return response()->json([
            'success' => true,
            'games'   => $games->map(fn ($g) => [
                'name'     => $g->name,
                'url'      => route('arcade.game', $g->slug),
                'category' => $g->category ? Str::title($g->category) : null,
                'icon'     => $g->thumbnail_url,
                'plays'    => Game::shortNumber($g->plays_count),
            ])->values(),
        ]);
    }

    // GET /game/{slug}  -> player + details on one page
    public function game(Request $request, $slug)
    {
        $game = Game::playable()->where('slug', $slug)->firstOrFail();
        $live = $game->liveVersion();

        $more = Game::playable()
            ->where('id', '!=', $game->id)
            ->orderByRaw('category = ? desc', [$game->category ?? ''])  // same category first
            ->orderByDesc('plays_count')
            ->limit(8)
            ->get();

        return view('arcade.game', [
            'game'    => $game,
            'live'    => $live,
            'playUrl' => $this->games->launchUrl($game),   // signed, public arcade
            'liked'      => $this->games->isLiked($game, $this->visitorId($request)),
            'more'       => $more,
            'categories' => $this->categories(),
        ]);
    }

    // POST /game/{slug}/like  -> toggle like for this browser
    public function like(Request $request, $slug)
    {
        $game      = Game::playable()->where('slug', $slug)->firstOrFail();
        $visitorId = $this->visitorId($request);

        if (!$visitorId) {
            $visitorId = 'web:' . Str::uuid();
            cookie()->queue('gh_vid', $visitorId, 60 * 24 * 365 * 2); // 2 years
        }

        $result = $this->games->toggleLike($game, $visitorId, $request->ip());

        return response()->json([
            'success' => true,
            'liked'   => $result['liked'],
            'likes'   => $result['likes'],
        ]);
    }

    // categories for the top menu
    private function categories()
    {
        return Game::playable()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');
    }

    private function visitorId(Request $request): ?string
    {
        $id = $request->cookie('gh_vid');

        return is_string($id) && str_starts_with($id, 'web:') ? $id : null;
    }
}
