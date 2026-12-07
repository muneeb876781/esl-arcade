<?php

namespace App\Http\Controllers\Player;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\PlaySession;
use App\Services\EconomyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/*
| Matches from the game page:
|   POST /session/start          {game}   -> {session}
|   POST /session/{token}/beat            (every 15s while the game is visible)
|   POST /session/{token}/end    {score}  -> credits earned + the next nudge
*/
class SessionController extends Controller
{
    public function __construct(private EconomyService $economy)
    {
    }

    public function start(Request $request)
    {
        $game = Game::playable()->forArcade($this->arcadeApp())->where('slug', (string) $request->input('game'))->first();
        if (!$game) {
            return response()->json(['success' => false, 'message' => 'Game not found.'], 404);
        }

        $player = Auth::guard('player')->user();
        $visitor = $request->cookie('gh_vid');

        if (!$player && $this->economy->guestSecondsLeft($this->arcadeApp(), is_string($visitor) ? $visitor : null) === 0) {
            return response()->json(['success' => false, 'signup' => true, 'message' => 'Sign up to keep playing.']);
        }
        if (!$player && !(is_string($visitor) && str_starts_with($visitor, 'web:'))) {
            $visitor = 'web:' . Str::uuid();
            cookie()->queue('gh_vid', $visitor, 60 * 24 * 365 * 2);
        }

        // the match is played in this arcade: credits go into the player's wallet for this app
        $appId = $this->appId();
        $awards = $player ? $this->economy->checkIn($player, $appId) : [];
        $session = $this->economy->startSession($game, $player, (string) $visitor, $appId ?: null);

        return response()->json([
            'success'   => true,
            'session'   => $session->token,
            'signed_in' => (bool) $player,
            'awards'    => $awards,   // daily login / streak, shown as a toast
            'balance'   => $player ? $this->economy->balance($player, $appId) : null,
        ]);
    }

    public function beat(Request $request, $token)
    {
        $session = $this->mine($request, $token);
        if ($session) {
            $this->economy->beat($session);
        }

        // guests: free play over -> the page asks them to sign up
        $signup = $session && !$session->player_id
            && $this->economy->guestSecondsLeft($this->arcadeApp(), $session->visitor) === 0;

        return response()->json(['success' => (bool) $session, 'signup' => $signup]);
    }

    public function end(Request $request, $token)
    {
        $session = $this->mine($request, $token);
        if (!$session) {
            return response()->json(['success' => false, 'message' => 'Session not found.'], 404);
        }

        $result = $this->economy->endSession($session, $request->input('score'));
        $player = Auth::guard('player')->user();
        $summary = $this->economy->summary($player, $player ? null : $session->visitor, (int) $session->api_client_id);

        return response()->json([
            'success'   => true,
            'signed_in' => (bool) $player,
            'credits'   => $result['credits'],
            'awards'    => $result['awards'],
            'preview'   => $result['preview'],        // guests: what they would have earned
            'preview_total' => $player ? null : $this->economy->guestPreview($session->visitor, (int) $session->api_client_id),
            'balance'   => $summary['balance'],
            'nudge'     => $summary['nudge'],
        ]);
    }

    // a session belongs to the signed-in player, or to this browser for guests
    private function mine(Request $request, $token): ?PlaySession
    {
        $session = PlaySession::where('token', (string) $token)->first();
        if (!$session) {
            return null;
        }
        $player = Auth::guard('player')->id();

        return ($session->player_id && $session->player_id === $player)
            || (!$session->player_id && $session->visitor === $request->cookie('gh_vid'))
            ? $session : null;
    }
}
