<?php

namespace App\Http\Controllers\Player;

use App\Http\Controllers\Controller;
use App\Models\ApiClient;
use App\Models\RewardRule;
use App\Services\EconomyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

// Wallet page: balance, today's goals, linked apps, convert, history, profile
class AccountController extends Controller
{
    public function __construct(private EconomyService $economy)
    {
    }

    // GET /account
    public function show()
    {
        $player = Auth::guard('player')->user();
        $appId = $this->appId();
        $this->economy->checkIn($player, $appId);
        $player->load('identities.client');

        // in an app's arcade the wallet only converts to that app; on TNZ Play to any app
        $apps = ApiClient::where('is_active', true)
            ->when($appId, fn ($q) => $q->whereKey($appId))
            ->where(fn ($q) => $q->where('convert_enabled', true)->orWhere('login_enabled', true))
            ->orderBy('name')
            ->get();

        return view('player.account', [
            'player'      => $player,
            'wallet'      => $this->economy->wallet($player, $appId),
            'summary'     => $this->economy->summary($player, null, $appId),
            'apps'        => $apps,
            'canLink'     => !$appId,   // linking other apps only on TNZ Play
            'history'     => $player->transactions()->where('app_id', $appId)->latest('id')->limit(30)->get(),
            'conversions' => $player->conversions()->where('wallet_app_id', $appId)->with('client')->latest('id')->limit(10)->get(),
            // just converted: shown in the result pop-up
            'converted'   => session('conversion') ? $player->conversions()->with('client')->find(session('conversion')) : null,
        ]);
    }

    // GET /me/today  -> json for the header chip and the Today card after a match
    public function today(Request $request)
    {
        $player = Auth::guard('player')->user();
        $summary = $this->economy->summary($player, $player ? null : $request->cookie('gh_vid'), $this->appId());

        return response()->json([
            'success'      => true,
            'signed_in'    => (bool) $player,
            'balance'      => $summary['balance'],
            'earned_today' => $summary['earned_today'],
            'daily_cap'    => $summary['daily_cap'],
            'preview'      => $summary['preview'],
            'nudge'        => $summary['nudge'],
        ]);
    }

    // POST /account/claim/{rule}
    public function claim(Request $request, RewardRule $rule)
    {
        $result = $this->economy->claim(Auth::guard('player')->user(), $rule, $this->appId());

        if ($request->expectsJson()) {
            return response()->json($result, $result['success'] ? 200 : 422);
        }

        return back()->with($result['success'] ? 'ok' : 'error', $result['message']);
    }

    // POST /account/link/{client}  -> the app sends an OTP to link the account
    public function link(Request $request, ApiClient $client)
    {
        $player = Auth::guard('player')->user();
        abort_unless($client->is_active && ($client->login_enabled || $client->convert_enabled), 404);
        abort_if($this->appId(), 404);   // app arcades are already tied to their app

        $identifier = $this->economy->cleanIdentifier($client, (string) $request->input('identifier'));
        if (!$identifier) {
            return back()->withErrors(['link' => "Enter a valid {$client->identifier_label}."]);
        }

        $result = $this->economy->sendAppOtp($client, $identifier, 'link', $player, ['wallet' => 0]);
        if (!$result['success']) {
            return back()->withErrors(['link' => $result['message']]);
        }

        return redirect()->route('player.otp', $result['otp']->token)->with('ok', $result['message']);
    }

    // POST /account/convert/{client}  -> OTP from the app, then the coins are sent
    public function convert(Request $request, ApiClient $client)
    {
        $player = Auth::guard('player')->user();
        $credits = (int) $request->input('credits');
        $wallet = $this->economy->wallet($player, $this->appId());

        $error = $this->economy->conversionError($wallet, $client, $credits);
        if ($error) {
            return back()->withInput()->withErrors(['convert' => $error]);
        }

        // their account in that app: linked already, or typed now
        $identity = $player->identities()->where('api_client_id', $client->id)->first();
        $identifier = $identity?->identifier
            ?? $this->economy->cleanIdentifier($client, (string) $request->input('identifier'));
        if (!$identifier) {
            return back()->withInput()->withErrors(['convert' => "Enter your {$client->name} {$client->identifier_label}."]);
        }

        // OTP every time (or only the first time, if the admin turned it off for this app)
        if ($client->otp_on_convert || !$identity) {
            $result = $this->economy->sendAppOtp($client, $identifier, 'convert', $player, ['credits' => $credits, 'wallet' => $wallet->app_id]);
            if (!$result['success']) {
                return back()->withInput()->withErrors(['convert' => $result['message']]);
            }

            return redirect()->route('player.otp', $result['otp']->token)->with('ok', $result['message']);
        }

        $conversion = $this->economy->convert($wallet, $client, $identifier, $credits);

        // the wallet page shows the result in a pop-up
        return redirect()->route('account')->with('conversion', $conversion->id);
    }

    // POST /account/profile  -> name, and email + password for players who came from an app
    public function profile(Request $request)
    {
        $player = Auth::guard('player')->user();

        $data = $request->validate([
            'name'     => 'nullable|string|max:100',
            'email'    => ['nullable', 'email', 'max:150', Rule::unique('players', 'email')->ignore($player->id)],
            'password' => 'nullable|string|min:8|confirmed',
        ]);

        $player->name = $data['name'] ?? $player->name;
        if ($this->arcadeApp()) {
            $data['email'] = $data['password'] = null;   // app arcades: name only
        }
        if (!empty($data['email'])) {
            $player->email = $data['email'];
        }
        if (!empty($data['password'])) {
            if (!$player->email) {
                return back()->withErrors(['email' => 'Add an email to sign in with a password.']);
            }
            $player->password = $data['password'];
        }
        $player->save();

        return back()->with('ok', 'Profile saved.');
    }
}
