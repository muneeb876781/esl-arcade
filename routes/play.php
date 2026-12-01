<?php

use App\Http\Controllers\MediaController;
use App\Http\Controllers\PlayController;
use App\Http\Controllers\UnityFileController;
use Illuminate\Support\Facades\Route;

/*
| Public game links. Loaded in RouteServiceProvider WITHOUT the "web" group:
| no session, no cookies, no CSRF — just the game html.
|
|   http://127.0.0.1:8000/play/eon-dash
|   https://yourdomain.pk/play/eon-dash
*/

Route::get('play/{slug}', [PlayController::class, 'show'])
    ->where('slug', '[A-Za-z0-9_-]+')
    ->middleware('throttle:300,1')
    ->name('play');

// Thumbnails and banners from storage/app/public, served by Laravel.
// No `storage:link` symlink needed, so it works the same locally and in production.
//   http://127.0.0.1:8000/media/thumbs/abc123.png
Route::get('media/{path}', [MediaController::class, 'show'])
    ->where('path', '.*')
    ->name('media');

// Unity WebGL build files, with the Content-Encoding / Content-Type headers Unity needs
//   http://127.0.0.1:8000/unity/space-run/v2/Build/space-run.wasm.gz
Route::get('unity/{path}', [UnityFileController::class, 'show'])
    ->where('path', '.*')
    ->name('unity.file');
