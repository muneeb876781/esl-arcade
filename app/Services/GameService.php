<?php

namespace App\Services;

use App\Models\ApiClient;
use App\Models\Game;
use App\Models\GameLike;
use App\Models\GameVersion;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use RecursiveDirectoryIterator;
use PhpZip\ZipFile;
use RecursiveIteratorIterator;

class GameService
{
    // ============================================================
    // Paths / URLs  (built from the CURRENT request host:
    // 127.0.0.1:8000 locally, your real domain in production)
    // ============================================================

    public function gamesPath(): string
    {
        return rtrim(config('gamehub.games_path'), '/');
    }

    // Signed link that plays the live version. Only works until it expires, so it can't be
    // copied to another site. $clientId = the app (0 = public arcade), $userRef = the app's user.
    //   https://yourdomain.pk/play/eon-dash?c=3&u=923001234567&expires=...&signature=...
    public function launchUrl(Game $game, int $clientId = 0, ?string $userRef = null): string
    {
        $params = ['slug' => $game->slug];

        if ($clientId) {
            $params['c'] = ApiClient::find($clientId)?->getRouteKey();   // public id, not the database id
        }
        if ($userRef !== null && $userRef !== '') {
            $params['u'] = $userRef;
        }

        // relative signature: still valid behind proxies / http->https / another host name
        $path = URL::temporarySignedRoute('play', now()->addHours($this->launchHours()), $params, false);

        return url($path);
    }

    public function launchHours(): int
    {
        return max(1, (int) config('gamehub.launch_hours', 6));
    }

    // Folder URL of one version (assets load from here)
    //   HTML5 games: /games/eon-dash/v3/   (static files, fastest)
    //   Unity games: /unity/eon-dash/v3/   (Laravel adds the headers Unity's .gz/.br files need)
    public function assetsUrl(GameVersion $version): string
    {
        $prefix = $version->engine === 'unity' ? 'unity/' : 'games/';

        return url($prefix . $version->path) . '/';
    }

    // Shared bridge, ?v= changes when the file changes (busts browser cache)
    public function bridgeUrl(): string
    {
        $file = $this->gamesPath() . '/sdk/bridge.js';

        return url('games/sdk/bridge.js') . '?v=' . (is_file($file) ? filemtime($file) : 1);
    }

    // ============================================================
    // Upload a new version: a zip (validate -> extract) or one .html file -> save row
    // ============================================================

    // $engine: 'html5' or 'unity' (what the admin picked; a Unity build is detected either way)
    public function uploadVersion(Game $game, UploadedFile $zipFile, ?int $userId = null, ?string $notes = null, string $engine = 'html5'): GameVersion
    {
        $this->checkWritable();

        $isHtml = $this->isHtmlUpload($zipFile);
        if ($isHtml && $engine === 'unity') {
            throw new \RuntimeException('A Unity WebGL build has several files. Zip the build folder (index.html + Build + TemplateData) and upload the zip.');
        }

        $version = (int) $game->versions()->max('version') + 1;
        $relPath = $game->slug . '/v' . $version;
        $target  = $this->gamesPath() . '/' . $relPath;

        // keep the original upload (private, not public)
        $uploadPath = $zipFile->storeAs('game-uploads/' . $game->slug, 'v' . $version . ($isHtml ? '.html' : '.zip'), 'local');

        try {
            if (is_dir($target)) {
                $this->deleteDir($target); // leftover from a failed upload
            }

            $info = $isHtml
                ? $this->saveHtmlFile(Storage::disk('local')->path($uploadPath), $target)
                : $this->extractZip(Storage::disk('local')->path($uploadPath), $target, $engine === 'unity');
            $unity = $this->detectUnity($target);

            if ($engine === 'unity' && !$unity) {
                throw new \RuntimeException(
                    "This zip doesn't look like a Unity WebGL build: no Build/*.loader.js found. "
                    . 'In Unity use File > Build Settings > WebGL > Build, then zip the output folder (index.html + Build + TemplateData).'
                );
            }

            $row = GameVersion::create([
                'game_id'          => $game->id,
                'version'          => $version,
                'path'             => $relPath,
                'engine'           => $unity ? 'unity' : 'html5',
                'compression'      => $unity['compression'] ?? null,
                'upload_path'      => $uploadPath,
                'single_file'      => $info['single_file'],
                'has_bridge_calls' => $info['has_bridge_calls'],
                'file_count'       => $info['files'],
                'size_bytes'       => $info['size'],
                'uploaded_by'      => $userId,
                'notes'            => $notes,
            ]);
        } catch (\Throwable $e) {
            $this->deleteDir($target);
            Storage::disk('local')->delete($uploadPath);
            throw $e;
        }

        // new upload goes live immediately
        $game->current_version = $version;
        $game->save();

        return $row;
    }

    // .html / .htm upload (a whole game in one file)
    public function isHtmlUpload(UploadedFile $file): bool
    {
        return in_array(strtolower($file->getClientOriginalExtension()), ['html', 'htm'], true);
    }

    // one .html file -> {target}/index.html. Same info as extractZip().
    public function saveHtmlFile(string $path, string $target): array
    {
        $html = (string) file_get_contents($path);
        $size = strlen($html);

        if ($size === 0) {
            throw new \RuntimeException('The HTML file is empty.');
        }
        if ($size > config('gamehub.max_unzipped_mb') * 1048576) {
            throw new \RuntimeException('The HTML file is too big (max ' . config('gamehub.max_unzipped_mb') . ' MB).');
        }
        if (!preg_match('/<(!doctype\s+html|html|head|body|script|canvas)\b/i', substr($html, 0, 200000))) {
            throw new \RuntimeException("This file doesn't look like an HTML game (no <html>, <body> or <script> found).");
        }

        if (!is_dir($target)) {
            mkdir($target, 0755, true);
        }
        file_put_contents($target . '/index.html', $html);

        return [
            'files'            => 1,
            'size'             => $size,
            'single_file'      => true,
            'has_bridge_calls' => $this->callsGameOver('index.html', $html),
        ];
    }

    // ============================================================
    // Validate + extract a zip safely. Returns info about the files.
    // ============================================================

    // Clear message instead of "mkdir(): Permission denied" when the web server can't write
    public function checkWritable(): void
    {
        $folders = [
            $this->gamesPath(),
            Storage::disk('local')->path(''),
            Storage::disk('public')->path(''),
        ];

        foreach ($folders as $dir) {
            $dir = rtrim($dir, '/\\');

            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }

            if (!is_dir($dir) || !is_writable($dir)) {
                $user = function_exists('posix_geteuid') && function_exists('posix_getpwuid')
                    ? (posix_getpwuid(posix_geteuid())['name'] ?? 'www-data')
                    : 'www-data';

                throw new \RuntimeException(
                    "The server can't write to {$dir}. Give the web server user ({$user}) write access, e.g. "
                    . "sudo chown -R \$USER:{$user} public/games storage bootstrap/cache && "
                    . 'sudo find public/games storage bootstrap/cache -type d -exec chmod 2775 {} \\;'
                );
            }
        }
    }

    // $large = Unity build: uses the bigger Unity size limits
    public function extractZip(string $zipPath, string $target, bool $large = false): array
    {
        // pure-PHP zip reader (nelexa/zip) — no ext-zip needed
        $zip = new ZipFile();

        try {
            $zip->openFile($zipPath);
        } catch (\Throwable $e) {
            throw new \RuntimeException('Could not open the zip file.');
        }

        try {
            return $this->extractEntries($zip, $target, $large);
        } finally {
            $zip->close();
        }
    }

    private function extractEntries(ZipFile $zip, string $target, bool $large = false): array
    {
        $allowed  = config('gamehub.allowed_extensions');
        $maxMb    = $large ? config('gamehub.unity_max_unzipped_mb') : config('gamehub.max_unzipped_mb');
        $maxBytes = $maxMb * 1024 * 1024;
        $maxFiles = $large ? config('gamehub.unity_max_files') : config('gamehub.max_files');

        // 1) collect real files + check every name
        $files = [];   // clean name => name inside zip
        $total = 0;

        foreach ($zip->getEntries() as $entry) {
            $original = $entry->getName();
            $name     = str_replace('\\', '/', $original);

            if ($entry->isDirectory() || str_ends_with($name, '/')) {
                continue; // folder entry
            }

            $base = basename($name);
            if (str_starts_with($name, '__MACOSX/') || $base === '.DS_Store' || $base === 'Thumbs.db') {
                continue; // junk from mac / windows
            }

            // block path tricks: ../../etc, /absolute, C:\...
            if (str_starts_with($name, '/') || str_contains($name, ':') || in_array('..', explode('/', $name), true)) {
                throw new \RuntimeException("Invalid file path in zip: {$name}");
            }

            if ($entry->isEncrypted()) {
                throw new \RuntimeException("Password-protected zips are not supported: {$name}");
            }

            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed, true)) {
                throw new \RuntimeException("File type not allowed: {$name}");
            }

            $total += (int) $entry->getUncompressedSize();
            $files[$name] = $original;
        }

        if (!$files) {
            throw new \RuntimeException('The zip is empty.');
        }

        if (count($files) > $maxFiles) {
            throw new \RuntimeException("Too many files in zip (max {$maxFiles}).");
        }

        if ($total > $maxBytes) {
            throw new \RuntimeException("Game is too big after unzip (max {$maxMb} MB).");
        }

        // 2) zip may have one top folder (my-game/index.html) -> strip it
        $names  = array_keys($files);
        $prefix = '';

        if (!in_array('index.html', $names, true)) {
            $first     = explode('/', $names[0])[0] . '/';
            $allInside = true;

            foreach ($names as $n) {
                if (!str_starts_with($n, $first)) {
                    $allInside = false;
                    break;
                }
            }

            if ($allInside && in_array($first . 'index.html', $names, true)) {
                $prefix = $first;
            } else {
                throw new \RuntimeException('index.html not found in the root of the zip.');
            }
        }

        // 3) write files ourselves
        $hasBridgeCalls = false;

        foreach ($files as $name => $original) {
            $rel  = substr($name, strlen($prefix));
            $dest = $target . '/' . $rel;

            if (!is_dir(dirname($dest))) {
                mkdir(dirname($dest), 0755, true);
            }

            try {
                $content = $zip->getEntryContents($original);
            } catch (\Throwable $e) {
                throw new \RuntimeException("Could not read {$name} from zip.");
            }

            file_put_contents($dest, $content);

            if (!$hasBridgeCalls && $this->callsGameOver($rel, $content)) {
                $hasBridgeCalls = true;
            }
        }

        return [
            'files'            => count($files),
            'size'             => $total,
            'single_file'      => count($files) === 1,
            'has_bridge_calls' => $hasBridgeCalls,
        ];
    }

    // Does this file call GameBridge.gameOver? Also looks inside Unity's gzipped
    // framework.js, where the .jslib code ends up. (.br can't be read without ext-brotli.)
    private function callsGameOver(string $rel, string $content): bool
    {
        $name = strtolower($rel);

        if (preg_match('/\.(html?|m?js)$/', $name)) {
            return str_contains($content, 'GameBridge.gameOver');
        }

        if (str_ends_with($name, '.js.gz') && strlen($content) < 60 * 1024 * 1024) {
            $plain = @gzdecode($content);
            return is_string($plain) && str_contains($plain, 'GameBridge.gameOver');
        }

        return false;
    }

    // Unity WebGL build? Returns ['compression' => 'gzip'|'brotli'|'fallback'|'none'] or null.
    //   Unity 2020+: Build/<name>.loader.js     Unity 2019 and older: Build/UnityLoader.js
    public function detectUnity(string $dir): ?array
    {
        if (!is_dir($dir . '/Build')) {
            return null;
        }

        $files = scandir($dir . '/Build') ?: [];
        $isUnity = false;
        $compression = 'none';

        foreach ($files as $f) {
            $lower = strtolower($f);

            if (str_ends_with($lower, '.loader.js') || $lower === 'unityloader.js') {
                $isUnity = true;
            }
            if (str_ends_with($lower, '.br')) {
                $compression = 'brotli';
            } elseif (str_ends_with($lower, '.gz') && $compression !== 'brotli') {
                $compression = 'gzip';
            } elseif (str_ends_with($lower, '.unityweb') && $compression === 'none') {
                $compression = 'fallback';    // "Decompression Fallback" builds
            }
        }

        return $isUnity ? ['compression' => $compression] : null;
    }

    // ============================================================
    // Build the HTML that is actually played (/play, /content, preview)
    // Files on disk stay untouched — bridge + <base> are added here,
    // so the same upload works on localhost and in production.
    // ============================================================

    public function renderHtml(Game $game, GameVersion $version): string
    {
        $html = $this->readIndex($version);

        $tags = '<base href="' . e($this->assetsUrl($version)) . '">'
            . $this->gameInfoScript($game, $version)
            . '<script src="' . e($this->bridgeUrl()) . '"></script>';

        return $this->insertIntoHead($html, $tags);
    }

    private function readIndex(GameVersion $version): string
    {
        $html = file_get_contents($this->gamesPath() . '/' . $version->path . '/index.html');

        // remove a bridge that older uploads had saved inside the file
        return preg_replace(
            '#<script id="gamehub-bridge">.*?</script><script src="[^"]*/sdk/bridge\.js"></script>#s',
            '',
            $html
        );
    }

    private function gameInfoScript(Game $game, GameVersion $version): string
    {
        return '<script id="gamehub-bridge">window.GAMEHUB_GAME='
            . json_encode(['slug' => $game->slug, 'version' => $version->version], JSON_HEX_TAG)
            . ';</script>';
    }

    public function insertIntoHead(string $html, string $tag): string
    {
        // right after <head ...>
        if (preg_match('/<head\b[^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE)) {
            $pos = $m[0][1] + strlen($m[0][0]);
            return substr($html, 0, $pos) . $tag . substr($html, $pos);
        }

        // no <head>: right after <html ...>
        if (preg_match('/<html\b[^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE)) {
            $pos = $m[0][1] + strlen($m[0][0]);
            return substr($html, 0, $pos) . '<head>' . $tag . '</head>' . substr($html, $pos);
        }

        return $tag . $html;
    }

    // ============================================================
    // Zip for mobile / offline (API: /download)
    // Bridge is copied INSIDE the zip so it works without internet.
    // Cached per version + bridge.js hash, so changing bridge.js rebuilds zips.
    // ============================================================

    public function downloadZipPath(Game $game, GameVersion $version): string
    {
        $bridgeFile = $this->gamesPath() . '/sdk/bridge.js';
        $hash       = substr(md5_file($bridgeFile), 0, 8);
        $dest       = Storage::disk('local')->path("game-downloads/{$game->slug}-v{$version->version}-{$hash}.zip");

        if (!file_exists($dest)) {
            $this->buildDownloadZip($game, $version, $bridgeFile, $dest);
        }

        return $dest;
    }

    public function buildDownloadZip(Game $game, GameVersion $version, string $bridgeFile, string $dest): void
    {
        if (!is_dir(dirname($dest))) {
            mkdir(dirname($dest), 0755, true);
        }

        $folder = $this->gamesPath() . '/' . $version->path;
        $tmp    = $dest . '.' . uniqid() . '.tmp';
        $zip    = new ZipFile();
        $files  = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, RecursiveDirectoryIterator::SKIP_DOTS));

        foreach ($files as $file) {
            $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($folder) + 1));

            if ($rel !== 'index.html') {
                $zip->addFile($file->getPathname(), $rel);
            }
        }

        // index.html with the LOCAL bridge (no <base>, everything is inside the zip)
        $html = $this->insertIntoHead(
            $this->readIndex($version),
            $this->gameInfoScript($game, $version) . '<script src="gamehub-bridge.js"></script>'
        );

        $zip->addFromString('index.html', $html);
        $zip->addFile($bridgeFile, 'gamehub-bridge.js');
        $zip->saveAsFile($tmp);
        $zip->close();

        rename($tmp, $dest);
    }

    // ============================================================
    // PHP upload limit (php.ini) — the smaller of upload_max_filesize and post_max_size
    // ============================================================

    public function phpUploadLimitBytes(): int
    {
        $upload = $this->iniBytes(ini_get('upload_max_filesize'));
        $post   = $this->iniBytes(ini_get('post_max_size'));

        $limits = array_filter([$upload, $post], fn ($v) => $v > 0);   // 0 = no limit

        return $limits ? min($limits) : PHP_INT_MAX;
    }

    // "40M" -> 41943040, "2G" -> bytes, "0" -> 0
    public function iniBytes($value): int
    {
        $value = trim((string) $value);
        if ($value === '') {
            return 0;
        }

        $number = (float) $value;
        $unit   = strtolower(substr($value, -1));

        return (int) match ($unit) {
            'g'     => $number * 1024 * 1024 * 1024,
            'm'     => $number * 1024 * 1024,
            'k'     => $number * 1024,
            default => $number,
        };
    }

    // ============================================================
    // Thumbnails / banners
    // ============================================================

    // Real image type from the file's first bytes (not its name):
    // png, jpg, gif, webp, avif, bmp, svg — or null if it isn't an image we allow.
    // Doesn't depend on the server's fileinfo version, so AVIF works on older PHP too.
    public function imageType(UploadedFile $file): ?string
    {
        $head = (string) @file_get_contents($file->getRealPath(), false, null, 0, 65536);   // SVGs can start with long comments

        if (str_starts_with($head, "\x89PNG\r\n\x1a\n")) {
            return 'png';
        }
        if (str_starts_with($head, "\xFF\xD8\xFF")) {
            return 'jpg';                                   // jpg, jpeg, jfif
        }
        if (str_starts_with($head, 'GIF87a') || str_starts_with($head, 'GIF89a')) {
            return 'gif';
        }
        if (substr($head, 0, 4) === 'RIFF' && substr($head, 8, 4) === 'WEBP') {
            return 'webp';
        }
        if (substr($head, 4, 4) === 'ftyp' && preg_match('/avi[fs]/', substr($head, 8, 40))) {
            return 'avif';                                  // still or animated AVIF
        }
        if (str_starts_with($head, 'BM') && strlen($head) > 26) {
            return 'bmp';
        }
        if (preg_match('/<svg[\s>]/i', $head)) {
            return 'svg';
        }

        return null;
    }

    // Save an uploaded image with a random name + its REAL extension.
    // Returns the path inside storage/app/public, e.g. "thumbs/Abc...xyz.avif"
    public function storeImage(UploadedFile $file, string $folder): string
    {
        $type = $this->imageType($file) ?? 'bin';

        return $file->storeAs($folder, Str::random(40) . '.' . $type, 'public');
    }

    // ============================================================
    // Plays + likes
    // ============================================================

    // Count one play. Same visitor + same game within 10 minutes = 1 play (refresh / retry).
    public function countPlay(Game $game, string $visitorKey, int $clientId = 0): bool
    {
        $key = 'gh:play:' . $game->id . ':' . sha1($visitorKey);

        if (!Cache::add($key, 1, now()->addMinutes(10))) {
            return false;
        }

        $game->increment('plays_count');

        // daily row per game + app (0 = public arcade)
        $today = now()->toDateString();
        $row   = fn () => DB::table('game_play_stats')
            ->where('game_id', $game->id)
            ->where('date', $today)
            ->where('api_client_id', $clientId);

        if (!$row()->increment('plays')) {
            try {
                DB::table('game_play_stats')->insert([
                    'game_id'       => $game->id,
                    'date'          => $today,
                    'api_client_id' => $clientId,
                    'plays'         => 1,
                ]);
            } catch (\Throwable $e) {
                $row()->increment('plays'); // another request created the row a moment ago
            }
        }

        return true;
    }

    // Plays per app for the last N days: [client_id => plays]  (0 = public arcade)
    public function playsByClient(int $days = 7, ?int $gameId = null): array
    {
        return DB::table('game_play_stats')
            ->selectRaw('api_client_id, SUM(plays) as plays')
            ->where('date', '>=', now()->subDays($days - 1)->toDateString())
            ->when($gameId, fn ($q) => $q->where('game_id', $gameId))
            ->groupBy('api_client_id')
            ->pluck('plays', 'api_client_id')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    public function isLiked(Game $game, ?string $visitorId): bool
    {
        if (!$visitorId) {
            return false;
        }

        return GameLike::where('game_id', $game->id)->where('visitor_id', $visitorId)->exists();
    }

    // Like / unlike. Returns ['liked' => bool, 'likes' => int]
    public function toggleLike(Game $game, string $visitorId, ?string $ip = null, ?int $apiClientId = null): array
    {
        $liked = DB::transaction(function () use ($game, $visitorId, $ip, $apiClientId) {
            $like = GameLike::where('game_id', $game->id)->where('visitor_id', $visitorId)->lockForUpdate()->first();

            if ($like) {
                $like->delete();
                Game::where('id', $game->id)->where('likes_count', '>', 0)->decrement('likes_count');
                return false;
            }

            GameLike::create([
                'game_id'       => $game->id,
                'visitor_id'    => $visitorId,
                'api_client_id' => $apiClientId,
                'ip'            => $ip,
            ]);
            Game::where('id', $game->id)->increment('likes_count');
            return true;
        });

        return [
            'liked' => $liked,
            'likes' => (int) Game::where('id', $game->id)->value('likes_count'),
        ];
    }

    // Plays between two days ('Y-m-d', from null = since the first play), as chart bars.
    // Up to 62 days: one bar per day. Longer: one bar per month.
    // Returns [['key' => '2026-12-14', 'label' => '14', 'title' => 'Sun 14 Dec', 'plays' => 12, 'today' => true], ...]
    public function playsChart(?string $from, string $to, ?int $gameId = null): array
    {
        $base = DB::table('game_play_stats')->where('date', '<=', $to)
            ->when($from, fn ($q) => $q->where('date', '>=', $from))
            ->when($gameId, fn ($q) => $q->where('game_id', $gameId));
        $from = $from ?: ((clone $base)->min('date') ?: $to);

        $start = Carbon::parse($from);
        $end = Carbon::parse($to);
        $byMonth = $start->diffInDays($end) > 61;
        $rows = (clone $base)
            ->selectRaw(($byMonth ? 'SUBSTR(date, 1, 7)' : 'date') . ' as k, SUM(plays) as plays')
            ->groupBy('k')->pluck('plays', 'k');

        $bars = [];
        $today = now()->toDateString();
        for ($d = $byMonth ? $start->copy()->startOfMonth() : $start->copy(); $d->lte($end); $byMonth ? $d->addMonthNoOverflow() : $d->addDay()) {
            $key = $byMonth ? $d->format('Y-m') : $d->toDateString();
            $bars[] = [
                'key'   => $key,
                'label' => $byMonth ? $d->format('M') : $d->format('j'),
                'title' => $byMonth ? $d->format('F Y') : $d->format('D j M'),
                'plays' => (int) ($rows[$key] ?? 0),
                'today' => !$byMonth && $key === $today,
            ];
        }

        return $bars;
    }

    // Plays per app between two days: [client_id => plays] (0 = public arcade)
    public function playsByClientBetween(?string $from, string $to, ?int $gameId = null): array
    {
        return DB::table('game_play_stats')
            ->selectRaw('api_client_id, SUM(plays) as plays')
            ->where('date', '<=', $to)
            ->when($from, fn ($q) => $q->where('date', '>=', $from))
            ->when($gameId, fn ($q) => $q->where('game_id', $gameId))
            ->groupBy('api_client_id')
            ->pluck('plays', 'api_client_id')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    // Plays per game between two days: [game_id => plays], most played first
    public function playsByGameBetween(?string $from, string $to, ?int $limit = null): array
    {
        return DB::table('game_play_stats')
            ->selectRaw('game_id, SUM(plays) as plays')
            ->where('date', '<=', $to)
            ->when($from, fn ($q) => $q->where('date', '>=', $from))
            ->groupBy('game_id')
            ->orderByDesc('plays')
            ->when($limit, fn ($q) => $q->limit($limit))
            ->pluck('plays', 'game_id')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    // Plays per day for the last N days: ['2026-11-30' => 12, ...] (missing days = 0)
    public function playsPerDay(int $days = 14, ?int $gameId = null): array
    {
        $from = now()->subDays($days - 1)->toDateString();

        $rows = DB::table('game_play_stats')
            ->selectRaw('date, SUM(plays) as plays')
            ->where('date', '>=', $from)
            ->when($gameId, fn ($q) => $q->where('game_id', $gameId))
            ->groupBy('date')
            ->pluck('plays', 'date');

        $result = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = now()->subDays($i)->toDateString();
            $result[$d] = (int) ($rows[$d] ?? 0);
        }

        return $result;
    }

    // ============================================================
    // Delete a game completely (files + zips)
    // ============================================================

    public function deleteGameFiles(Game $game): void
    {
        $this->deleteDir($this->gamesPath() . '/' . $game->slug);

        Storage::disk('local')->deleteDirectory('game-uploads/' . $game->slug);

        foreach (glob(Storage::disk('local')->path('game-downloads/' . $game->slug . '-v*.zip')) ?: [] as $f) {
            @unlink($f);
        }

        if ($game->thumbnail) {
            Storage::disk('public')->delete($game->thumbnail);
        }
        if ($game->banner) {
            Storage::disk('public')->delete($game->banner);
        }
    }

    public function deleteDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($items as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }

        rmdir($dir);
    }

    // ---------- search ----------

    // Forgiving search: finds "untangle" for "untangel", "ten pair" for "tenpair", "pipe" for "pipes".
    // Returns the matching games, best match first. Fine for a catalogue of a few hundred games.
    public function searchGames($games, string $query)
    {
        $q = $this->searchText($query);
        if ($q === '') {
            return $games;
        }
        $words = explode(' ', $q);

        $scored = [];
        foreach ($games as $game) {
            $name     = $this->searchText($game->name);
            $category = $this->searchText((string) $game->category);
            $about    = $this->searchText((string) $game->description);
            $nameWords = explode(' ', $name);

            $score = 0;

            // whole query
            if (str_starts_with($name, $q)) {
                $score += 120;
            } elseif (str_contains($name, $q) || str_contains(str_replace(' ', '', $name), str_replace(' ', '', $q))) {
                $score += 90;
            } elseif ($category !== '' && str_contains($category, $q)) {
                $score += 50;
            } else {
                similar_text(str_replace(' ', '', $name), str_replace(' ', '', $q), $percent);
                if ($percent >= 70) {
                    $score += (int) $percent - 10;
                }
            }

            // each word must match something (name word, category, or description)
            $matched = 0;
            foreach ($words as $w) {
                $best = 0;
                foreach ($nameWords as $nw) {
                    if (str_starts_with($nw, $w)) {
                        $best = max($best, 30);
                    } elseif (strlen($w) >= 3 && str_contains($nw, $w)) {
                        $best = max($best, 22);
                    } elseif (strlen($w) >= 4 && levenshtein($w, substr($nw, 0, strlen($w) + 1)) <= (strlen($w) >= 7 ? 2 : 1)) {
                        $best = max($best, 18);           // typo: one or two letters off
                    }
                }
                if (!$best && $category !== '' && (str_starts_with($category, $w) || (strlen($w) >= 4 && levenshtein($w, $category) <= 1))) {
                    $best = 14;
                }
                if (!$best && strlen($w) >= 4 && preg_match('/\b' . preg_quote($w, '/') . '/', $about)) {
                    $best = 6;
                }
                if ($best) {
                    $matched++;
                    $score += $best;
                }
            }

            if ($score > 0 && ($matched === count($words) || $score >= 60)) {
                $scored[] = ['game' => $game, 'score' => $score];
            }
        }

        // best score first; keep the original order (sort chips) for equal scores
        usort($scored, fn ($a, $b) => $b['score'] <=> $a['score']);

        return collect(array_column($scored, 'game'));
    }

    // lowercase letters/numbers only, single spaces
    private function searchText(string $text): string
    {
        $text = strtolower($text);
        $text = preg_replace('/[^a-z0-9]+/', ' ', $text);

        return trim($text);
    }
}
