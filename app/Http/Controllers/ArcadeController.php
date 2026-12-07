<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Services\EconomyService;
use App\Services\GameService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ArcadeController extends Controller
{
    public function __construct(private GameService $games, private EconomyService $economy)
    {
    }

    // GET /  -> arcade home
    public function home(Request $request)
    {
        $sort     = in_array($request->sort, ['popular', 'new', 'liked'], true) ? $request->sort : 'popular';
        $category = $request->filled('category') ? $request->category : null;
        $search   = trim((string) $request->q);

        $query = $this->catalogue()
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

        // hero: a featured game, otherwise the most played one
        $featured = $this->catalogue()->where('is_featured', true)->orderBy('sort_order')->first()
            ?? $this->catalogue()->orderByDesc('plays_count')->first();

        // hero collage: featured game (big tile) + up to 8 more, games with pictures first
        $collage   = collect();
        $trending  = collect();
        $spotlight = collect();

        if ($featured) {
            $others = $this->catalogue()
                ->where('id', '!=', $featured->id)
                ->orderByRaw('thumbnail is null')
                ->orderByDesc('plays_count')
                ->limit(8)
                ->get();

            $collage = collect([$featured])->merge($others);

            $trending = $this->catalogue()
                ->where('id', '!=', $featured->id)
                ->orderByDesc('plays_count')
                ->limit(3)
                ->get();

            // banner under the collage: featured games first, games with a banner picture first
            $spotlight = $this->catalogue()
                ->where('id', '!=', $featured->id)
                ->orderByDesc('is_featured')
                ->orderByRaw('banner is null')
                ->orderByRaw('thumbnail is null')
                ->orderBy('sort_order')
                ->orderByDesc('plays_count')
                ->limit(5)
                ->get();
        }

        // sections under the hero (home page only)
        $slider = collect();   // sideways row of popular games
        $rows   = collect();   // one row per category: a big feature card + more games
        $latest = null;        // newest game, shown as a slim banner
        $newest = collect();   // compact strip of new games
        $more   = collect();   // games from small categories

        if (!$category && $search === '') {
            $all = $this->catalogue()->orderByDesc('plays_count')->get();

            $slider = $all->where('id', '!=', $featured?->id)->take(12)->values();

            $rows = $all->filter(fn ($g) => $g->category)
                ->groupBy('category')
                ->filter(fn ($list) => $list->count() >= 4)
                ->sortByDesc(fn ($list) => $list->sum('plays_count'))
                ->map(function ($list) use ($featured) {
                    // big card: a featured game, else one with a banner, else the most played
                    // (never the hero game, which is already big at the top)
                    $pool = $list->where('id', '!=', $featured?->id);
                    $big  = $pool->firstWhere('is_featured', true)
                        ?? $pool->first(fn ($g) => $g->banner)
                        ?? $pool->first();

                    return [
                        'big'   => $big,
                        'games' => $list->where('id', '!=', $big->id)->take(8)->values(),
                        'count' => $list->count(),
                    ];
                });

            $byDate = $all->sortByDesc('created_at')->values();
            $latest = $byDate->first();
            $newest = $byDate->skip(1)->take(10)->values();
            $more   = $all->filter(fn ($g) => !$g->category || !$rows->has($g->category))->take(20)->values();
        }

        return view('arcade.home', [
            'games'      => $games,
            'featured'   => $featured,
            'collage'    => $collage,
            'trending'   => $trending,
            'spotlight'  => $spotlight,
            'slider'     => $slider,
            'rows'       => $rows,
            'latest'     => $latest,
            'newest'     => $newest,
            'more'       => $more,
            'featuredLiked' => $featured ? $this->games->isLiked($featured, $this->visitorId($request)) : false,
            // the full grid: category pages, search, a chosen sort, or a home page with too few games for rows
            'showAll'    => $category || $search !== '' || $request->filled('sort') || $rows->isEmpty(),
            'today'      => $this->todayCard($request),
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

        $games = $this->games->searchGames($this->catalogue()->orderByDesc('plays_count')->get(), $search)->take(6);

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
        $game = $this->catalogue()->where('slug', $slug)->firstOrFail();
        $live = $game->liveVersion();

        $more = $this->catalogue()
            ->where('id', '!=', $game->id)
            ->orderByRaw('category = ? desc', [$game->category ?? ''])  // same category first
            ->orderByDesc('plays_count')
            ->limit(8)
            ->get();

        $player = Auth::guard('player')->user();
        if ($player) {
            $this->economy->checkIn($player, $this->appId());
        }

        // app arcades can ask guests to sign up first, or after some free play
        $guestLeft = $player ? null : $this->economy->guestSecondsLeft($this->arcadeApp(), $request->cookie('gh_vid'));
        if ($guestLeft === 0) {
            return redirect()->guest(route('player.login'))->with('error', 'Sign up to play. It’s free, and you keep the credits you earn.');
        }

        return view('arcade.game', [
            'guestLeft' => $guestLeft,
            'game'    => $game,
            'live'    => $live,
            'playUrl' => $this->games->launchUrl($game, $this->appId()),   // signed; plays count for the app
            'liked'      => $this->games->isLiked($game, $this->visitorId($request)),
            'more'       => $more,
            'categories' => $this->categories(),
        ]);
    }

    // POST /game/{slug}/like  -> toggle like for this browser
    public function like(Request $request, $slug)
    {
        $game      = $this->catalogue()->where('slug', $slug)->firstOrFail();
        $visitorId = $this->visitorId($request);

        if (!$visitorId) {
            $visitorId = 'web:' . Str::uuid();
            cookie()->queue('gh_vid', $visitorId, 60 * 24 * 365 * 2); // 2 years
        }

        $result = $this->games->toggleLike($game, $visitorId, $request->ip(), $this->arcadeApp()?->id);

        return response()->json([
            'success' => true,
            'liked'   => $result['liked'],
            'likes'   => $result['likes'],
        ]);
    }

    // games in this arcade: an app's own games (ESL, ZVL...), or all games on TNZ Play
    private function catalogue()
    {
        return Game::playable()->forArcade($this->arcadeApp());
    }

    // category tiles under the top bar: name => icon url (the most played game's icon)
    private function categories()
    {
        return $this->catalogue()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->orderByDesc('plays_count')
            ->get()
            ->groupBy('category')
            ->map(fn ($list) => optional($list->first(fn ($g) => $g->thumbnail))->thumbnail_url)
            ->sortKeys();
    }

    // the "Today" card: goals + nudge for players, a preview for guests
    private function todayCard(Request $request): ?array
    {
        $player = Auth::guard('player')->user();
        if ($player) {
            $this->economy->checkIn($player, $this->appId());
        }
        $summary = $this->economy->summary($player, $player ? null : $this->visitorId($request), $this->appId());

        // nothing to show when there are no goals and earning is off
        if (!$summary['earning_on'] && !count($summary['goals'])) {
            return null;
        }

        return $summary + [
            'signed_in' => (bool) $player,
            'convert'   => $player ? $this->economy->convertHint($player, $this->appId()) : null,
        ];
    }

    private function visitorId(Request $request): ?string
    {
        $id = $request->cookie('gh_vid');

        return is_string($id) && str_starts_with($id, 'web:') ? $id : null;
    }
}
