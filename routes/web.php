<?php

use App\Http\Controllers\Admin\ApiClientController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GameController;
use App\Http\Controllers\ArcadeController;
use App\Http\Controllers\DocsController;
use App\Http\Controllers\Player\AccountController;
use App\Http\Controllers\Player\AuthController as PlayerAuthController;
use App\Http\Controllers\Player\SessionController;
use App\Http\Controllers\Admin\ConversionController;
use App\Http\Controllers\Admin\EconomyController;
use App\Http\Controllers\Admin\PlayerController;
use Illuminate\Support\Facades\Route;

// ------------------------------------------------------------
// Public arcade
// ------------------------------------------------------------
Route::get('/', [ArcadeController::class, 'home'])->name('home');
Route::get('search/suggest', [ArcadeController::class, 'suggest'])->middleware('throttle:60,1')->name('arcade.suggest');
Route::get('game/{slug}', [ArcadeController::class, 'game'])->where('slug', '[A-Za-z0-9_-]+')->name('arcade.game');
Route::get('docs', [DocsController::class, 'show'])->name('docs');   // API guide (docs/API.md)
Route::post('game/{slug}/like', [ArcadeController::class, 'like'])
    ->where('slug', '[A-Za-z0-9_-]+')
    ->middleware('throttle:30,1')
    ->name('arcade.like');

// ------------------------------------------------------------
// Players: sign in, wallet, matches
// ------------------------------------------------------------
Route::middleware('guest:player')->group(function () {
    Route::get('login', [PlayerAuthController::class, 'showLogin'])->name('player.login');
    Route::post('login', [PlayerAuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('register', [PlayerAuthController::class, 'showRegister'])->name('player.register');
    Route::post('register', [PlayerAuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('login/app/{client}', [PlayerAuthController::class, 'showAppLogin'])->name('player.app-login');
    Route::post('login/app/{client}', [PlayerAuthController::class, 'appSend'])->middleware('throttle:10,1');
});
Route::get('otp/{token}', [PlayerAuthController::class, 'showOtp'])->name('player.otp');
Route::post('otp/{token}', [PlayerAuthController::class, 'verifyOtp'])->middleware('throttle:10,1');
Route::get('auth/handoff/{token}', [PlayerAuthController::class, 'handoff'])->name('player.handoff');
Route::post('logout', [PlayerAuthController::class, 'logout'])->name('player.logout');

Route::middleware('auth:player')->group(function () {
    Route::get('account', [AccountController::class, 'show'])->name('account');
    Route::post('account/claim/{rule}', [AccountController::class, 'claim'])->middleware('throttle:30,1')->name('account.claim');
    Route::post('account/link/{client}', [AccountController::class, 'link'])->middleware('throttle:10,1')->name('account.link');
    Route::post('account/convert/{client}', [AccountController::class, 'convert'])->middleware('throttle:10,1')->name('account.convert');
    Route::post('account/profile', [AccountController::class, 'profile'])->name('account.profile');
});
Route::get('me/today', [AccountController::class, 'today'])->middleware('throttle:60,1')->name('me.today');

Route::post('session/start', [SessionController::class, 'start'])->middleware('throttle:30,1')->name('session.start');
Route::post('session/{token}/beat', [SessionController::class, 'beat'])->middleware('throttle:20,1')->name('session.beat');
Route::post('session/{token}/end', [SessionController::class, 'end'])->middleware('throttle:30,1')->name('session.end');

// ------------------------------------------------------------
// Admin
// ------------------------------------------------------------
Route::prefix('admin')->group(function () {

    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');

        Route::redirect('/', '/admin/dashboard');
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Games
        Route::get('games', [GameController::class, 'index'])->name('games.index');
        Route::get('games/create', [GameController::class, 'create'])->name('games.create');
        Route::post('games', [GameController::class, 'store'])->name('games.store');
        Route::get('games/{game}', [GameController::class, 'show'])->name('games.show');
        Route::get('games/{game}/edit', [GameController::class, 'edit'])->name('games.edit');
        Route::put('games/{game}', [GameController::class, 'update'])->name('games.update');
        Route::post('games/{game}/toggle', [GameController::class, 'toggle'])->name('games.toggle');
        Route::delete('games/{game}', [GameController::class, 'destroy'])->name('games.destroy');
        Route::get('games/{game}/preview/{version:version}', [GameController::class, 'preview'])
            ->scopeBindings()
            ->name('games.preview');

        // Versions
        Route::post('games/{game}/versions', [GameController::class, 'uploadVersion'])->name('games.versions.upload');
        Route::post('games/{game}/versions/{version:version}/rollback', [GameController::class, 'rollback'])
            ->scopeBindings()
            ->name('games.versions.rollback');

        // API clients
        Route::get('clients', [ApiClientController::class, 'index'])->name('clients.index');
        Route::post('clients', [ApiClientController::class, 'store'])->name('clients.store');
        Route::get('clients/{client}/edit', [ApiClientController::class, 'edit'])->name('clients.edit');
        Route::put('clients/{client}', [ApiClientController::class, 'update'])->name('clients.update');
        Route::post('clients/{client}/toggle', [ApiClientController::class, 'toggle'])->name('clients.toggle');
        Route::post('clients/{client}/regenerate', [ApiClientController::class, 'regenerate'])->name('clients.regenerate');
        Route::delete('clients/{client}', [ApiClientController::class, 'destroy'])->name('clients.destroy');

        // Economy: settings + reward rules
        Route::get('economy', [EconomyController::class, 'index'])->name('economy.index');
        Route::put('economy/settings', [EconomyController::class, 'saveSettings'])->name('economy.settings');
        Route::get('economy/rules/create', [EconomyController::class, 'create'])->name('economy.rules.create');
        Route::post('economy/rules', [EconomyController::class, 'store'])->name('economy.rules.store');
        Route::get('economy/rules/{rule}/edit', [EconomyController::class, 'edit'])->name('economy.rules.edit');
        Route::put('economy/rules/{rule}', [EconomyController::class, 'update'])->name('economy.rules.update');
        Route::post('economy/rules/{rule}/toggle', [EconomyController::class, 'toggle'])->name('economy.rules.toggle');
        Route::delete('economy/rules/{rule}', [EconomyController::class, 'destroy'])->name('economy.rules.destroy');

        // Players + wallets
        Route::get('players', [PlayerController::class, 'index'])->name('players.index');
        Route::get('players/{player}', [PlayerController::class, 'show'])->name('players.show');
        Route::post('players/{player}/adjust', [PlayerController::class, 'adjust'])->name('players.adjust');
        Route::post('players/{player}/status', [PlayerController::class, 'status'])->name('players.status');

        // Conversions to apps
        Route::get('conversions', [ConversionController::class, 'index'])->name('conversions.index');
    });
});
