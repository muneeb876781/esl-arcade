<?php

use App\Http\Controllers\Api\GameApiController;
use App\Http\Controllers\Api\PlayerApiController;
use App\Http\Controllers\DemoAppController;
use Illuminate\Support\Facades\Route;

/*
| All routes here get the /api prefix and the "api" middleware group
| (rate limit 120/min, set in RouteServiceProvider).
|
| Every request needs header:  X-API-KEY: <key from admin > API Clients>
| A key only sees the games allowed for it (admin > API Clients > Edit).
*/

Route::middleware('api.key')->group(function () {
    Route::get('games', [GameApiController::class, 'index']);                    // 1) games this app may show
    Route::get('games/{slug}', [GameApiController::class, 'show']);              // details
    Route::get('games/{slug}/launch', [GameApiController::class, 'launch']);     // 2) signed link to load the game
    Route::get('games/{slug}/content', [GameApiController::class, 'content']);   // html for iframe srcdoc
    Route::get('games/{slug}/download', [GameApiController::class, 'download']); // zip for mobile / offline
    Route::post('games/{slug}/play', [GameApiController::class, 'play']);        // count a play (content/download apps)
    Route::post('games/{slug}/like', [GameApiController::class, 'like']);        // like / unlike for one app user

    // send a player who is signed in to your app: returns a one-time sign-in link
    Route::post('handoff', [PlayerApiController::class, 'handoff'])->middleware('throttle:60,1');
});

// Pretend app for testing (DEMO_APP=true only). No API key: it checks our signature like a real app would.
if (config('gamehub.demo_app')) {
    Route::prefix('demo-app')->group(function () {
        Route::post('send-otp', [DemoAppController::class, 'sendOtp']);
        Route::post('verify-otp', [DemoAppController::class, 'verifyOtp']);
        Route::post('credit', [DemoAppController::class, 'credit']);
    });
}
