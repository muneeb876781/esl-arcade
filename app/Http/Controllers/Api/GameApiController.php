<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiClient;
use App\Models\Game;
use App\Models\GameVersion;
use App\Services\GameService;
use Illuminate\Http\Request;

class GameApiController extends Controller
{
    public function __construct(private GameService $games)
    {
    }

    // GET /api/games?category=arcade&sort=popular|new|liked
    public function index(Request $request)
    {
        $client = $this->client($request);

        $query = Game::with('versions')->playable();

        // access rule: only the games this key is allowed to use
        if (!$client->all_games) {
            $query->whereIn('id', $client->games()->pluck('games.id'));
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->sort === 'new') {
            $query->orderByDesc('created_at');
        } elseif ($request->sort === 'liked') {
            $query->orderByDesc('likes_count');
        } elseif ($request->sort === 'popular') {
            $query->orderByDesc('plays_count');
        } else {
            $query->orderBy('sort_order')->orderBy('name');
        }

        $data = [];

        foreach ($query->get() as $game) {
            $version = $game->liveVersion();
            if ($version) {
                $data[] = $this->formatGame($client, $game, $version);
            }
        }

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    // GET /api/games/{slug}?user_ref=123   (user_ref optional -> adds "liked")
    public function show(Request $request, $slug)
    {
        [$game, $version] = $this->findLive($request, $slug);

        $data = $this->formatGame($this->client($request), $game, $version, true);

        if ($request->filled('user_ref')) {
            $data['liked'] = $this->games->isLiked($game, $this->visitorId($request));
        }

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    // GET /api/games/{slug}/content  -> html for <iframe srcDoc>
    public function content(Request $request, $slug)
    {
        $this->allowed($request, 'content_url');
        [$game, $version] = $this->findLive($request, $slug);

        return response()->json([
            'success' => true,
            'data'    => [
                'slug'        => $game->slug,
                'version'     => $version->version,
                'single_file' => $version->single_file,
                'html'        => $this->games->renderHtml($game, $version),
            ],
        ])->header('Cache-Control', 'private, max-age=300');
    }

    // GET /api/games/{slug}/download  -> zip for mobile WebView / offline
    public function download(Request $request, $slug)
    {
        $this->allowed($request, 'download_url');
        [$game, $version] = $this->findLive($request, $slug);

        $path = $this->games->downloadZipPath($game, $version);

        return response()->download($path, "{$game->slug}-v{$version->version}.zip", [
            'Content-Type'  => 'application/zip',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    // GET /api/games/{slug}/launch?user_ref=123
    // Step 2 for apps: a signed link that loads this game, made for this app (+ user).
    // Put data.url in an <iframe> or WebView. Get a fresh one each time a user opens a game.
    public function launch(Request $request, $slug)
    {
        $request->validate(['user_ref' => 'nullable|string|max:100']);
        $this->allowed($request, 'launch_api');

        [$game, $version] = $this->findLive($request, $slug);

        $hours = $this->games->launchHours();

        return response()->json([
            'success' => true,
            'data'    => [
                'slug'        => $game->slug,
                'name'        => $game->name,
                'orientation' => $game->orientation,
                'version'     => $version->version,
                'url'         => $this->games->launchUrl($game, $this->client($request)->id, $request->user_ref),
                'expires_in'  => $hours * 3600,
                'expires_at'  => now()->addHours($hours)->toIso8601String(),
            ],
        ])->header('Cache-Control', 'no-store');
    }

    // POST /api/games/{slug}/play   { user_ref?: "123" }
    // For apps using /content or /download. (Launch links count plays by themselves.)
    public function play(Request $request, $slug)
    {
        $request->validate(['user_ref' => 'nullable|string|max:100']);

        [$game] = $this->findLive($request, $slug);

        $who     = $request->filled('user_ref') ? $this->visitorId($request) : 'ip:' . $request->ip();
        $counted = $this->games->countPlay($game, $who, $this->client($request)->id);

        return response()->json([
            'success' => true,
            'counted' => $counted,   // false = same user played this game in the last 10 min
            'plays'   => (int) $game->fresh()->plays_count,
        ]);
    }

    // POST /api/games/{slug}/like   { user_ref: "123" }   -> like / unlike
    public function like(Request $request, $slug)
    {
        $request->validate(['user_ref' => 'required|string|max:100']);

        [$game] = $this->findLive($request, $slug);

        $result = $this->games->toggleLike(
            $game,
            $this->visitorId($request),
            $request->ip(),
            $this->client($request)->id
        );

        return response()->json([
            'success' => true,
            'liked'   => $result['liked'],
            'likes'   => $result['likes'],
        ]);
    }

    // ------------------------------------------------------------

    private function client(Request $request): ApiClient
    {
        return $request->attributes->get('api_client');
    }

    // one id per app user: "client3:9230012345"
    private function visitorId(Request $request): string
    {
        return 'client' . $this->client($request)->id . ':' . $request->user_ref;
    }

    // the app was set not to get this link (Admin -> API keys -> Game API fields): the endpoint is off for it too
    private function allowed(Request $request, string $field): void
    {
        if (!in_array($field, $this->client($request)->apiFields(), true)) {
            abort(response()->json(['success' => false, 'message' => 'This API key can’t use ' . $field . '.'], 403));
        }
    }

    private function findLive(Request $request, string $slug): array
    {
        $game = Game::playable()->where('slug', $slug)->firstOrFail();

        if (!$this->client($request)->canAccess($game)) {
            abort(response()->json([
                'success' => false,
                'message' => 'This game is not allowed for this API key.',
            ], 403));
        }

        $version = $game->versions()
            ->where('version', $game->current_version)
            ->firstOrFail();

        return [$game, $version];
    }

    private function formatGame(ApiClient $client, Game $game, GameVersion $version, bool $detail = false): array
    {
        $apiBase = url('/api/games/' . $game->slug);

        $data = [
            'slug'         => $game->slug,
            'name'         => $game->name,
            'description'  => $game->description,
            'category'     => $game->category,
            'orientation'  => $game->orientation,
            'featured'     => $game->is_featured,
            'thumbnail'    => $game->thumbnail_url,
            'banner'       => $game->banner_url,
            'version'      => $version->version,
            'single_file'  => $version->single_file,
            'engine'       => $version->engine ?? 'html5',
            'plays'        => $game->plays_count,
            'likes'        => $game->likes_count,
            'launch_api'   => $apiBase . '/launch',
            'page_url'     => route('arcade.game', $game->slug),
            'content_url'  => $apiBase . '/content',
            'download_url' => $apiBase . '/download',
        ];

        // only the fields this app is set to get (Admin -> API keys -> Game API fields)
        $data = array_intersect_key($data, array_flip(array_merge(['slug', 'name'], $client->apiFields())));

        if ($detail) {
            $data['size_bytes'] = $version->size_bytes;
            $data['updated_at'] = $version->created_at?->toIso8601String();
        }

        return $data;
    }
}
