<?php

namespace App\Http\Controllers;

use App\Models\ApiClient;
use App\Models\Game;
use App\Services\GameService;
use Illuminate\Http\Request;

class PlayController extends Controller
{
    public function __construct(private GameService $games)
    {
    }

    // GET /play/{slug}?c={app}&u={user}&expires=...&signature=...
    // Only signed links work. They come from the arcade page or from
    // GET /api/games/{slug}/launch for apps.
    public function show(Request $request, $slug)
    {
        if (!$request->hasValidRelativeSignature()) {
            return $this->blocked('This game link has expired. Go back and open the game again.');
        }

        $game = Game::playable()->where('slug', $slug)->first();

        if (!$game) {
            return $this->blocked('This game is not available right now.', 404);
        }

        $version = $game->versions()->where('version', $game->current_version)->first();

        if (!$version) {
            return $this->blocked('This game is not available right now.', 404);
        }

        // link made for an app: the app must still be active and allowed to use this game
        // (c = the app's public id)
        $clientId = 0;
        $publicId = (string) $request->query('c', '');

        if ($publicId !== '') {
            $client = ApiClient::where('public_id', $publicId)->first();

            if (!$client || !$client->is_active || !$client->canAccess($game)) {
                return $this->blocked('This game is not available in this app.');
            }
            $clientId = $client->id;
        }

        // count the play for this app (+ user if the app sent one)
        $userRef = (string) $request->query('u', '');
        $visitor = $userRef !== ''
            ? 'client' . $clientId . ':' . $userRef
            : $request->ip() . '|' . $request->userAgent();

        $this->games->countPlay($game, $visitor, $clientId);

        return response($this->games->renderHtml($game, $version), 200, [
            'Content-Type'  => 'text/html; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }

    private function blocked(string $message, int $status = 403)
    {
        return response()->view('arcade.blocked', ['message' => $message], $status)
            ->header('Cache-Control', 'no-store');
    }
}
