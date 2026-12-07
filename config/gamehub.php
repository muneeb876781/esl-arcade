<?php

return [

    // Name shown as the logo (text only) and in page titles
    'brand'       => env('APP_BRAND', 'TNZ PLAY'),
    'brand_title' => env('APP_BRAND_TITLE', 'TNZ Play'),

    // Folder where extracted games live (served as /games/... by the web server).
    // Game links are built from the current host automatically:
    //   local: http://127.0.0.1:8000/play/{slug}
    //   prod:  https://yourdomain.pk/play/{slug}
    'games_path' => env('GAMES_PATH', public_path('games')),

    // Economy: days (daily caps, goals, streaks) reset at midnight in this timezone
    'economy_timezone' => env('ECONOMY_TIMEZONE', 'Asia/Karachi'),

    // Built-in pretend app for testing app sign-in / conversions (see DemoAppController). Keep off in production.
    'demo_app'        => (bool) env('DEMO_APP', false),
    'demo_app_secret' => env('DEMO_APP_SECRET', 'demo-secret'),

    // EngageTrax (analytics + campaigns). TNZ Play's own keys; each app arcade can have its own keys in Admin -> API keys.
    // Empty server key = nothing is sent from the server; empty website key = no script tag.
    'engagetrax_url'        => env('ENGAGETRAX_URL', 'https://engagetrax.com/api/v1'),
    'engagetrax_script'     => env('ENGAGETRAX_SCRIPT', 'https://engagetrax.com/js/engagetrax.js'),
    'engagetrax_web_key'    => env('ENGAGETRAX_WEB_KEY'),
    'engagetrax_server_key' => env('ENGAGETRAX_SERVER_KEY'),

    // How long a launch link (/play/{slug}?...&signature=) keeps working, in hours
    'launch_hours' => (int) env('GAMES_LAUNCH_HOURS', 6),

    // Upload limits
    'max_zip_mb'      => (int) env('GAMES_MAX_ZIP_MB', 50),
    'max_unzipped_mb' => (int) env('GAMES_MAX_UNZIPPED_MB', 200),
    'max_files'       => (int) env('GAMES_MAX_FILES', 1000),

    // Unity WebGL builds are bigger (wasm + data files)
    'unity_max_zip_mb'      => (int) env('GAMES_UNITY_MAX_ZIP_MB', 100),
    'unity_max_unzipped_mb' => (int) env('GAMES_UNITY_MAX_UNZIPPED_MB', 500),
    'unity_max_files'       => (int) env('GAMES_UNITY_MAX_FILES', 5000),

    // Only these file types are allowed inside a game zip (no php, no .htaccess, no exe)
    'allowed_extensions' => [
        'html', 'htm', 'js', 'mjs', 'css', 'json', 'map', 'txt', 'xml',
        'png', 'apng', 'jpg', 'jpeg', 'jfif', 'gif', 'webp', 'avif', 'svg', 'ico', 'bmp',
        'mp3', 'ogg', 'oga', 'opus', 'wav', 'flac', 'm4a', 'aac', 'weba',
        'mp4', 'm4v', 'webm', 'ogv',
        'woff', 'woff2', 'ttf', 'otf', 'eot',
        'wasm', 'atlas', 'fnt', 'bin', 'glb', 'gltf', 'ktx2', 'basis', 'csv', 'tsv',
        // Unity WebGL: compressed build files, data, old-format builds, asset bundles
        'gz', 'br', 'data', 'unityweb', 'mem', 'symbols', 'jsgz', 'datagz', 'memgz', 'unity3d', 'bundle', 'assetbundle', 'manifest',
    ],

    // Slugs that can't be used (folder / route names)
    'reserved_slugs' => ['sdk', 'admin', 'api', 'storage', 'play', 'games', 'unity', 'media', 'docs', 'game'],
];
