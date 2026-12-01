<?php

namespace App\Http\Controllers;

class UnityFileController extends Controller
{
    // Content-Type by the file's real type (".wasm.gz" -> wasm)
    private array $types = [
        'js'       => 'application/javascript',
        'mjs'      => 'application/javascript',
        'wasm'     => 'application/wasm',
        'json'     => 'application/json',
        'data'     => 'application/octet-stream',
        'unityweb' => 'application/octet-stream',
        'mem'      => 'application/octet-stream',
        'symbols'  => 'application/octet-stream',
        'bundle'   => 'application/octet-stream',
        'unity3d'  => 'application/octet-stream',
        'html'     => 'text/html; charset=UTF-8',
        'css'      => 'text/css',
        'png'      => 'image/png',
        'jpg'      => 'image/jpeg',
        'jpeg'     => 'image/jpeg',
        'gif'      => 'image/gif',
        'webp'     => 'image/webp',
        'avif'     => 'image/avif',
        'svg'      => 'image/svg+xml',
        'ico'      => 'image/x-icon',
        'mp3'      => 'audio/mpeg',
        'ogg'      => 'audio/ogg',
        'wav'      => 'audio/wav',
        'mp4'      => 'video/mp4',
        'webm'     => 'video/webm',
        'woff'     => 'font/woff',
        'woff2'    => 'font/woff2',
        'ttf'      => 'font/ttf',
        'txt'      => 'text/plain; charset=UTF-8',
        'xml'      => 'application/xml',
    ];

    // GET /unity/{slug}/v{n}/{file}
    // Serves Unity WebGL build files with the headers Unity needs:
    //   Build/game.wasm.gz  -> Content-Type: application/wasm + Content-Encoding: gzip
    //   Build/game.data.br  -> Content-Type: application/octet-stream + Content-Encoding: br
    // Works on every server (also `php artisan serve`), no web server config needed.
    public function show($path)
    {
        $path = str_replace('\\', '/', $path);

        if (str_contains($path, '..')) {
            abort(404);
        }

        $base = realpath(config('gamehub.games_path'));
        $file = $base ? realpath($base . DIRECTORY_SEPARATOR . $path) : false;

        if (!$file || !is_file($file) || !str_starts_with($file, $base . DIRECTORY_SEPARATOR)) {
            abort(404);
        }

        $name = strtolower(basename($file));

        // only file types allowed in game zips (never .php etc.)
        if (!in_array(pathinfo($name, PATHINFO_EXTENSION), config('gamehub.allowed_extensions'), true)) {
            abort(404);
        }

        // "game.wasm.gz" -> encoding gzip, real type wasm
        $encoding = null;
        $inner    = $name;

        if (str_ends_with($name, '.gz')) {
            $encoding = 'gzip';
            $inner    = substr($name, 0, -3);
        } elseif (str_ends_with($name, '.br')) {
            $encoding = 'br';
            $inner    = substr($name, 0, -3);
        }

        $ext = pathinfo($inner, PATHINFO_EXTENSION);

        $headers = [
            'Content-Type'                => $this->types[$ext] ?? 'application/octet-stream',
            'Cache-Control'               => 'public, max-age=31536000, immutable',  // folders are versioned (/v3/)
            'Access-Control-Allow-Origin' => '*',
            'X-Content-Type-Options'      => 'nosniff',
        ];

        if ($encoding) {
            $headers['Content-Encoding'] = $encoding;
        }

        return response()->file($file, $headers);
    }
}
