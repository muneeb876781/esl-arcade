<?php

namespace App\Http\Controllers\Player;

use App\Http\Controllers\Controller;
use App\Models\ApiClient;
use App\Models\OtpRequest;
use App\Models\Player;
use App\Models\PlayerIdentity;
use App\Services\EconomyService;
use App\Services\EngageTraxService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/*
| Player sign in:
|   1) email + password
|   2) "Sign in with ESL / ZVL": the app sends an OTP, we check it with the app
|   3) handoff link: an app sends an already signed-in player (see Api\PlayerApiController)
*/
class AuthController extends Controller
{
    public function __construct(private EconomyService $economy, private EngageTraxService $etx)
    {
    }

    // GET /login  (in an app's arcade: straight to "Sign in with ESL")
    public function showLogin(Request $request)
    {
        $app = $this->arcadeApp();
        $next = $this->nextPath($request);
        if ($next) {
            session()->put('url.intended', url($next));   // back here after signing in
        }

        // the app has its own sign-up page: send them there (it signs them in with the handoff API)
        if ($app && $app->signup_url) {
            return redirect()->away($app->signupLink($next));
        }
        if ($app && $app->login_enabled) {
            return redirect()->route('player.app-login', $app);
        }

        return view('player.login', ['apps' => $app ? collect() : $this->loginApps()]);
    }

    // POST /login
    public function login(Request $request)
    {
        abort_if($this->arcadeApp(), 404);   // app arcades sign in with the app only

        $data = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        if (!Auth::guard('player')->attempt($data, $request->boolean('remember'))) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'Wrong email or password.']);
        }

        return $this->afterLogin($request, Auth::guard('player')->user(), null, 'email');
    }

    // GET /register
    public function showRegister()
    {
        if ($this->arcadeApp()) {
            return redirect()->route('player.login');
        }

        return view('player.register', ['apps' => $this->loginApps()]);
    }

    // POST /register
    public function register(Request $request)
    {
        abort_if($this->arcadeApp(), 404);

        $data = $request->validate([
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|max:150|unique:players,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $player = $this->economy->createPlayer($data);
        Auth::guard('player')->login($player, true);

        return $this->afterLogin($request, $player, null, 'email', true);
    }

    // POST /logout
    public function logout(Request $request)
    {
        Auth::guard('player')->logout();
        $request->session()->regenerateToken();   // "from_app" stays: an ESL player keeps seeing ESL Arcade

        return redirect()->route('home');
    }

    // GET /login/app/{client}  -> ask for the app identifier (mobile number...)
    public function showAppLogin(ApiClient $client)
    {
        abort_unless($client->is_active && $client->login_enabled, 404);
        abort_if($this->arcadeApp() && $this->arcadeApp()->id !== $client->id, 404);
        if ($this->arcadeApp() && $client->signup_url) {
            return redirect()->away($client->signupLink($this->nextPath(request())));
        }

        return view('player.app-login', ['client' => $client]);
    }

    // POST /login/app/{client}  -> the app sends an OTP
    public function appSend(Request $request, ApiClient $client)
    {
        abort_unless($client->is_active && $client->login_enabled, 404);

        $identifier = $this->economy->cleanIdentifier($client, (string) $request->input('identifier'));
        if (!$identifier) {
            return back()->withInput()->withErrors(['identifier' => "Enter a valid {$client->identifier_label}."]);
        }

        $result = $this->economy->sendAppOtp($client, $identifier, 'login');
        if (!$result['success']) {
            return back()->withInput()->withErrors(['identifier' => $result['message']]);
        }

        return redirect()->route('player.otp', $result['otp']->token)->with('ok', $result['message']);
    }

    // GET /otp/{token}  -> enter the code (sign in, link an app, confirm a conversion)
    public function showOtp($token)
    {
        $otp = OtpRequest::where('token', $token)->firstOrFail();
        if ($otp->purpose !== 'login') {
            abort_unless(Auth::guard('player')->id() === $otp->player_id, 403);
        }

        return view('player.otp', ['otp' => $otp, 'client' => $otp->client]);
    }

    // POST /otp/{token}
    public function verifyOtp(Request $request, $token)
    {
        $otp = OtpRequest::where('token', $token)->firstOrFail();
        $player = Auth::guard('player')->user();
        if ($otp->purpose !== 'login') {
            abort_unless($player && $player->id === $otp->player_id, 403);
        }

        $request->validate(['otp' => 'required|string|max:12']);
        $result = $this->economy->verifyAppOtp($otp, $request->input('otp'));
        if (!$result['success']) {
            return back()->withErrors(['otp' => $result['message']]);
        }

        $client = $otp->client;

        // 1) sign in (creates the account the first time)
        if ($otp->purpose === 'login') {
            [$player, $created] = $this->economy->playerForIdentity($client, $otp->identifier, $result['name']);
            if (!$player->isActive() && $player->status === 'banned') {
                return redirect()->route('player.login')->withErrors(['email' => 'This account is blocked.']);
            }
            Auth::guard('player')->login($player, !$client->session_only);   // session-only apps: no "remember me"
            $request->session()->regenerate();
            $this->rememberApp($request, $client, $client->app_url);   // from now on: this app's arcade

            return $this->afterLogin($request, $player, $client->id, 'otp', $created);
        }

        // 2) link an app account (the "linked" bonus goes into the wallet they linked from)
        $walletApp = (int) ($otp->payload['wallet'] ?? 0);
        $error = $this->economy->linkIdentity($player, $client, $otp->identifier, $walletApp);
        if ($error) {
            return redirect()->route('account')->withErrors(['link' => $error]);
        }
        if ($otp->purpose === 'link') {
            return redirect()->route('account')->with('ok', "{$client->name} account linked.");
        }

        // 3) confirm a conversion
        $credits = (int) ($otp->payload['credits'] ?? 0);
        $wallet = $this->economy->wallet($player, $walletApp);
        $error = $this->economy->conversionError($wallet, $client, $credits);
        if ($error) {
            return redirect()->route('account')->withErrors(['convert' => $error]);
        }
        $conversion = $this->economy->convert($wallet, $client, $otp->identifier, $credits);

        // the wallet page shows the result in a pop-up
        return redirect()->route('account')->with('conversion', $conversion->id);
    }

    // GET /auth/handoff/{token}  -> one-time link an app made for a player
    public function handoff(Request $request, $token)
    {
        $data = Cache::pull('handoff:' . $token);
        if (!$data) {
            return redirect()->route('home')->with('error', 'That link has expired. Open it again from your app.');
        }

        $player = Player::find($data['player_id']);
        if (!$player || $player->status === 'banned') {
            return redirect()->route('home');
        }

        $client = ApiClient::find($data['client_id']);
        Auth::guard('player')->login($player, !($client?->session_only));   // session-only apps: no "remember me"
        $request->session()->regenerate();
        if ($client) {
            $this->rememberApp($request, $client, $data['return_url']);
            if (!empty($data['return_url'])) {
                PlayerIdentity::where('player_id', $player->id)->where('api_client_id', $client->id)->update(['return_url' => $data['return_url']]);
            }
        }
        $request->session()->flash('signed_in_now', true);   // session-only arcades: this tab may stay signed in
        $this->economy->checkIn($player, (int) $data['client_id']);
        $this->keepGuestCredits($request, $player, (int) $data['client_id']);
        $this->etxSignedIn($player, (int) $data['client_id'], 'handoff', false);   // the API call already sent "signup" for new players

        if (!empty($data['next'])) {
            return redirect($data['next']);              // where they were before signing up
        }

        return $data['game']
            ? redirect()->route('arcade.game', $data['game'])
            : redirect()->route('home');
    }

    // EngageTrax: who they are, then "signup" (new players) and "login"
    private function etxSignedIn(Player $player, int $appId, string $method, bool $new): void
    {
        $this->etx->identify($player, $appId);
        if ($new) {
            $this->etx->track($player, $appId, 'signup', ['channel' => $method], 'signup_' . $player->getRouteKey());
        }
        $this->etx->track($player, $appId, 'login', ['method' => $method]);
    }

    // credits they earned as a guest today go into their wallet, with a toast on the next page
    private function keepGuestCredits(Request $request, Player $player, int $appId): void
    {
        $vid = $request->cookie('gh_vid');
        $kept = $this->economy->keepGuestCredits($player, is_string($vid) ? $vid : null, $appId);
        if ($kept > 0) {
            $request->session()->flash('ok', '+' . number_format($kept) . ' credits from your guest play are in your wallet.');
        }
    }

    // a path on this site to come back to: ?next=/game/pipe-pals, else the page that sent them to sign in
    private function nextPath(Request $request): ?string
    {
        $next = (string) $request->query('next', '');
        if ($next === '' && ($intended = session('url.intended'))) {
            $parts = parse_url($intended);
            if (($parts['host'] ?? null) === $request->getHost()) {
                $next = ($parts['path'] ?? '/') . (isset($parts['query']) ? '?' . $parts['query'] : '');
            }
        }

        return preg_match('#^/(?![/\\\\])[^\s\\\\]{0,300}$#', $next) && !str_starts_with($next, '/login') ? $next : null;
    }

    private function afterLogin(Request $request, Player $player, ?int $appId = null, string $method = 'email', bool $new = false)
    {
        $this->etxSignedIn($player, $appId ?? $this->appId(), $method, $new);
        $request->session()->regenerate();
        $request->session()->flash('signed_in_now', true);   // session-only arcades: this tab may stay signed in
        $this->economy->checkIn($player, $appId ?? $this->appId());
        $this->keepGuestCredits($request, $player, $appId ?? $this->appId());

        return redirect()->intended(route('home'));
    }

    // this browser now shows the app's arcade (its look, its games, its wallet) + "Back to app"
    private function rememberApp(Request $request, ApiClient $client, ?string $returnUrl): void
    {
        $request->session()->put('from_app', [
            'client_id' => $client->id,
            'name'      => $client->name,
            'url'       => $returnUrl ?: $client->app_url,
        ]);
    }

    private function loginApps()
    {
        return ApiClient::where('is_active', true)->where('login_enabled', true)->orderBy('name')->get();
    }
}
