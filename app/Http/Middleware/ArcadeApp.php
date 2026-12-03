<?php

namespace App\Http\Middleware;

use App\Models\ApiClient;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

/*
| Which app's arcade is this? (ESL Arcade, ZVL Games... or plain TNZ Play)
|   1) the app's own address (api_clients.arcade_host), e.g. games.jazzesl.com.pk
|   2) the app the player came from in this browser (session "from_app", set by the
|      handoff link or "Sign in with ESL")
|   3) none: TNZ Play, all games, TNZ wallet
| Controllers read it with $this->arcadeApp() / $this->appId(); views get $arcadeApp.
*/
class ArcadeApp
{
    public function handle(Request $request, Closure $next)
    {
        $app = ApiClient::where('is_active', true)->where('arcade_host', $request->getHost())->first();

        if (!$app && $request->hasSession() && ($id = $request->session()->get('from_app.client_id'))) {
            $app = ApiClient::where('is_active', true)->find($id);
        }

        // session-only app: the session cookie ends when the browser / app is closed
        if ($app && $app->session_only) {
            config(['session.expire_on_close' => true]);
        }

        $request->attributes->set('arcade_app', $app);
        View::share('arcadeApp', $app);

        return $next($request);
    }
}
