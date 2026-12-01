<?php

namespace App\Http\Controllers;

class MediaController extends Controller
{
    // Only these file types are served
    private array $types = [
        'png'  => 'image/png',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'jfif' => 'image/jpeg',
        'gif'  => 'image/gif',
        'webp' => 'image/webp',
        'avif' => 'image/avif',
        'svg'  => 'image/svg+xml',
        'bmp'  => 'image/bmp',
        'ico'  => 'image/x-icon',
    ];

    // GET /media/{path}  -> file from storage/app/public (thumbnails, banners)
    // Works on every server without `php artisan storage:link`.
    public function show($path)
    {
        $path = str_replace('\\', '/', $path);

        if (str_contains($path, '..')) {
            abort(404);
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (!isset($this->types[$ext])) {
            abort(404);
        }

        $base = realpath(storage_path('app/public'));
        $file = $base ? realpath($base . DIRECTORY_SEPARATOR . $path) : false;

        // file must exist and be inside storage/app/public
        if (!$file || !is_file($file) || !str_starts_with($file, $base . DIRECTORY_SEPARATOR)) {
            abort(404);
        }

        $headers = [
            'Content-Type'           => $this->types[$ext],
            // uploaded files get random names, so they never change -> cache for a year
            'Cache-Control'          => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ];

        // an uploaded SVG must never run scripts
        if ($ext === 'svg') {
            $headers['Content-Security-Policy'] = "default-src 'none'; style-src 'unsafe-inline'; img-src data:";
        }

        return response()->file($file, $headers);
    }
}
