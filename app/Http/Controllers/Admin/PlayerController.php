<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiClient;
use App\Models\Player;
use App\Models\PlaySession;
use App\Services\EconomyService;
use Illuminate\Http\Request;

// Admin > Players: find a player, see their wallet, add/remove credits, freeze
class PlayerController extends Controller
{
    public function __construct(private EconomyService $economy)
    {
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->input('q'));
        $range = $this->dateRange($request, 'all');   // when they joined

        $players = Player::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('public_id', $q)
                        ->orWhereHas('identities', fn ($i) => $i->where('identifier', 'like', "%{$q}%"));
                    if (ctype_digit($q)) {
                        $w->orWhere('id', (int) $q);
                    }
                });
            })
            ->when($request->input('status'), fn ($query, $s) => $query->where('status', $s))
            ->when($range['start'], fn ($query) => $query->where('created_at', '>=', $range['start']))
            ->where('created_at', '<=', $range['end'])
            ->when($this->walletAppId($request->input('app')) !== null, fn ($query) => $query->whereHas('wallets', fn ($w) => $w->where('app_id', $this->walletAppId($request->input('app')))))
            ->with(['identities.client', 'wallets.client'])
            ->withSum('wallets as total_credits', 'credits')
            ->orderByDesc($request->input('sort') === 'credits' ? 'total_credits' : 'id')
            ->paginate(30)
            ->withQueryString();

        return view('players.index', [
            'players' => $players,
            'q'       => $q,
            'range'   => $range,
            'apps'    => ApiClient::orderBy('name')->get(['id', 'public_id', 'name']),
        ]);
    }

    public function show(Request $request, Player $player)
    {
        $player->load(['identities.client', 'wallets.client']);
        $wallets = $player->wallets->sortBy('app_id')->values();
        $walletApp = $this->walletAppId($request->input('wallet'));

        // flagged matches (too many per hour...) help spot farming
        $flagged = PlaySession::where('player_id', $player->id)->whereNotNull('flag')->count();

        // history, play and conversions in the dates picked
        $range = $this->dateRange($request, 'all');
        $between = fn ($column) => fn ($q) => $q->when($range['start'], fn ($q) => $q->where($column, '>=', $range['start']))->where($column, '<=', $range['end']);

        return view('players.show', [
            'player'      => $player,
            'wallets'     => $wallets->map(fn ($w) => ['wallet' => $w, 'today' => $this->economy->earnedToday($w)]),
            'walletApp'   => $walletApp,
            'range'       => $range,
            'history'     => $player->transactions()->when($walletApp !== null, fn ($q) => $q->where('app_id', $walletApp))
                ->where($between('created_at'))->latest('id')->paginate(40)->withQueryString(),
            'conversions' => $player->conversions()->with('client')->where($between('created_at'))->latest('id')->limit(20)->get(),
            'sessions'    => $player->sessions()->with(['game', 'client'])->where($between('started_at'))->latest('id')->limit(15)->get(),
            'matches'     => PlaySession::where('player_id', $player->id)->where('counted', true)->count(),
            'flagged'     => $flagged,
        ]);
    }

    // add or remove credits by hand, always with a reason
    public function adjust(Request $request, Player $player)
    {
        $data = $request->validate([
            'wallet' => 'required|string|max:16',
            'amount' => 'required|integer|not_in:0|min:-10000000|max:10000000',
            'reason' => 'required|string|max:200',
        ]);
        $appId = $this->walletAppId($data['wallet']);
        if ($appId === null) {
            return back()->with('error', 'That app no longer exists.');
        }

        $wallet = $this->economy->wallet($player, $appId);
        $done = $this->economy->adminAdjust($wallet, (int) $data['amount'], $data['reason'], (int) $request->user()->id);

        return back()->with($done ? 'success' : 'error', $done
            ? ($done > 0 ? "Added {$done} credits." : 'Removed ' . abs($done) . ' credits.')
            : 'Not done: the wallet can’t go below zero.');
    }

    public function status(Request $request, Player $player)
    {
        $data = $request->validate(['status' => 'required|in:active,frozen,banned']);
        $player->update(['status' => $data['status']]);

        return back()->with('success', match ($data['status']) {
            'frozen' => 'Wallet frozen: no earning or converting.',
            'banned' => 'Player banned.',
            default  => 'Player active again.',
        });
    }

    // wallet in URLs and forms: "tnz" = the TNZ Play wallet, otherwise the app's public id
    private function walletAppId(?string $key): ?int
    {
        if ($key === null || $key === '') {
            return null;
        }
        if ($key === 'tnz') {
            return 0;
        }

        return ApiClient::where('public_id', $key)->value('id');
    }
}
