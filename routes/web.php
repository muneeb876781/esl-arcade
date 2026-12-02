<?php

use App\Http\Controllers\Admin\ApiClientController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GameController;
use App\Http\Controllers\ArcadeController;
use App\Http\Controllers\DocsController;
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
        Route::get('games/{game}/preview/{version}', [GameController::class, 'preview'])
            ->scopeBindings()
            ->name('games.preview');

        // Versions
        Route::post('games/{game}/versions', [GameController::class, 'uploadVersion'])->name('games.versions.upload');
        Route::post('games/{game}/versions/{version}/rollback', [GameController::class, 'rollback'])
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
    });
});
