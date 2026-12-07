<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Services\EconomyService;
use App\Services\EngageTraxService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class PlayerApiController extends Controller
{
    public function __construct(private EconomyService $economy)
    {
    }

    /*
    | POST /api/handoff   (header X-API-KEY)
    | Your backend sends a player who is already signed in to your app.
    |   { "identifier": "03001234567", "name": "Ali", "return_url": "https://jazzesl.com.pk/games", "game": "eon-dash" }
    | -> { "success": true, "url": "https://tnzplay.pk/auth/handoff/...", "expires_in": 300 }
    | Open the url in the browser / WebView. It works once, for 5 minutes.
    */
    public function handoff(Request $request)
    {
        $client = $request->attributes->get('api_client');
        if (!$client->handoff_enabled) {
            return response()->json(['success' => false, 'message' => 'Handoff is not enabled for this API key.'], 403);
        }

        $identifier = $this->economy->cleanIdentifier($client, (string) $request->input('identifier'));
        if (!$identifier) {
            return response()->json(['success' => false, 'message' => "Send a valid identifier ({$client->identifier_label})."], 422);
        }

        $returnUrl = (string) $request->input('return_url', $client->app_url);
        if ($returnUrl && !preg_match('#^https?://#i', $returnUrl)) {
            return response()->json(['success' => false, 'message' => 'return_url must start with http:// or https://'], 422);
        }

        // where to land: a path on the arcade (the "next" we added to the app's sign-up link)
        $next = (string) $request->input('next', '');
        if ($next !== '' && !preg_match('#^/(?![/\\\\])[^\s\\\\]{0,300}$#', $next)) {
            return response()->json(['success' => false, 'message' => 'next must be a path on the arcade, like /game/pipe-pals'], 422);
        }

        $game = $request->input('game');
        if ($game && !Game::playable()->forArcade($client)->where('slug', $game)->exists()) {
            return response()->json(['success' => false, 'message' => 'Game not found, or not assigned to this API key.'], 404);
        }

        [$player, $created] = $this->economy->playerForIdentity($client, $identifier, $request->input('name'));
        if ($player->status === 'banned') {
            return response()->json(['success' => false, 'message' => 'This player is blocked.'], 403);
        }
        if ($created) {
            $etx = app(EngageTraxService::class);
            $etx->identify($player, $client->id);
            $etx->track($player, $client->id, 'signup', ['channel' => 'handoff'], 'signup_' . $player->getRouteKey());
        }

        $token = Str::random(48);
        Cache::put('handoff:' . $token, [
            'player_id'   => $player->id,
            'client_id'   => $client->id,
            'client_name' => $client->name,
            'return_url'  => $returnUrl ?: null,
            'game'        => $game ?: null,
            'next'        => $next ?: null,
        ], now()->addMinutes(5));

        // the app's own arcade address when it has one (games.jazzesl.com.pk), else this site
        $base = $client->arcade_host ? $request->getScheme() . '://' . $client->arcade_host : url('/');

        return response()->json([
            'success'     => true,
            'url'         => rtrim($base, '/') . route('player.handoff', $token, false),
            'expires_in'  => 300,
            'new_player'  => $created,
            'credits'     => $this->economy->balance($player, $client->id),   // their wallet for this app
        ]);
    }
}
