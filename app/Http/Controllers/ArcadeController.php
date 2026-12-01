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
            ->when($category, fn ($q) => $q->where('category', $category))
            ->when($search !== '', fn ($q) => $q->where('name', 'like', '%' . $search . '%'));

        if ($sort === 'new') {
            $query->orderByDesc('created_at');
        } elseif ($sort === 'liked') {
            $query->orderByDesc('likes_count')->orderByDesc('plays_count');
        } else {
            $query->orderBy('sort_order')->orderByDesc('plays_count');
        }

        $games = $query->get();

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
            'categories' => $this->categories(),
            'sort'       => $sort,
            'category'   => $category,
            'search'     => $search,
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
