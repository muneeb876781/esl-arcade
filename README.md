# 🎮 Game Hub

Upload hyper-casual HTML games once. Players use the public arcade, and your apps (React web, mobile WebView, partners) load the same games through an API.

- **Public arcade:** `/` shows every live game; `/game/{slug}` has the player and details on one page, with likes
- **Plays and likes** counted for every game, with a 14-day chart on the dashboard
- **Per-key game access:** each API key can use all games or only the ones you pick

- **Admin panel:** upload a zip or a single .html file, versions and rollback, live preview with a bridge event log, API keys
- **API, 3 delivery modes:** signed launch link (iframe/WebView), `content` (HTML for `srcDoc`), `download` (zip for mobile/offline)
- **GameBridge:** a standard `postMessage` contract, auto-injected into every game on upload

---

## 1. Install

Full **Laravel 10** project (PHP 8.1+, MySQL 8, extensions: pdo_mysql, mbstring, fileinfo). Zips are handled in pure PHP by `nelexa/zip`, so the PHP zip extension is **not** needed.

```bash
cd game-hub
composer install
cp .env.example .env
php artisan key:generate
```

> If you unzip this over an older copy, delete `vendor/` and `composer.lock` first, then run `composer install`.

Set DB details in `.env`, then create the tables with **one** of these:

**Upgrading from an earlier copy?** Run `php artisan migrate`. If you set up with the SQL file instead, import `database/game_hub_upgrade.sql` (plays, likes, access rules), `database/game_hub_upgrade_2.sql` (plays per app), `database/game_hub_upgrade_3.sql` (Unity) `database/game_hub_upgrade_4.sql` (players, credits, conversions) and `database/game_hub_upgrade_5.sql` (a wallet and an arcade per app) and `database/game_hub_upgrade_6.sql` (arcade header colours) and `database/game_hub_upgrade_7.sql` (public ids in URLs) and `database/game_hub_upgrade_8.sql` (mobile numbers in one format; `php artisan migrate` also merges duplicate accounts) and `database/game_hub_upgrade_9.sql` (sign app players out when the browser closes) and `database/game_hub_upgrade_10.sql` (each player’s own link back to their app) and `database/game_hub_upgrade_11.sql` (app sign-up page and guest rules) `database/game_hub_upgrade_12.sql` (EngageTrax keys per app) and `database/game_hub_upgrade_13.sql` (game API fields per app), skipping any you already ran. After upgrading run `php artisan config:clear` and `php artisan view:clear`.

```bash
# A) migrations + admin user
php artisan migrate --seed

# B) or import the SQL file (tables + admin + sample API key) — for LOCAL testing
mysql -u root -p < database/game_hub.sql

# C) PRODUCTION: empty schema, no sample key, no default password, never drops tables
mysql -u USER -p game_hub < database/game_hub_production.sql
php artisan db:seed --force   # admin from ADMIN_EMAIL / ADMIN_PASSWORD in .env
```

Then:

```bash
php artisan serve
```

On Linux servers also give write access: `chmod -R 775 public/games storage bootstrap/cache`

Open http://127.0.0.1:8000 for the arcade, and http://127.0.0.1:8000/admin to log in with **admin@gamehub.local / ChangeMe@123**. Change the password right away.

Run the tests: `php artisan test`

### Where things are wired (Laravel 10)

| What | File |
|---|---|
| `api.key` middleware alias | `app/Http/Kernel.php` |
| API rate limit (120/min) | `app/Providers/RouteServiceProvider.php` |
| JSON 404 for the API | `app/Exceptions/Handler.php` |
| Admin redirect after login | `RouteServiceProvider::HOME` = `/admin/dashboard` |
| Public `/play` and `/media` routes (no session) | `routes/play.php`, loaded in `RouteServiceProvider` |

### PHP upload limits

Big zips need bigger PHP limits (php.ini):

```ini
upload_max_filesize = 60M
post_max_size = 64M
memory_limit = 256M
```


---

## 2. Pages and links

| Page | Local | Who |
|---|---|---|
| Arcade home | `http://127.0.0.1:8000/` | Everyone |
| Game page (player + details + like) | `http://127.0.0.1:8000/game/eon-dash` | Everyone |
| Game only (for iframes in apps) | `http://127.0.0.1:8000/play/eon-dash?…&signature=…` | Signed links only |
| Player sign-in / sign-up | `http://127.0.0.1:8000/login` · `/register` | Everyone |
| Wallet (credits, goals, convert) | `http://127.0.0.1:8000/account` | Signed-in players |
| Admin dashboard | `http://127.0.0.1:8000/admin` | Login |

In production the same paths work on your domain (`https://yourdomain.pk/game/eon-dash`). The host comes from the request, so nothing changes between local and production.

- `/play/{slug}` always plays the **live** version, and only opens with a **signed link** that expires (6 hours by default, `GAMES_LAUNCH_HOURS`). The arcade page makes its own; apps get one from `GET /api/games/{slug}/launch`. Copying the link to another site stops working when it expires, and app links stop at once if the app's key is turned off or loses access to the game.
- Hidden games return 404 on `/game` and `/play`. Admins can still preview any version from the game page in admin.
- Uploaded files are **never modified**. The bridge and a `<base>` tag are added when the game is served, so one upload works on every host.
- **Featured:** tick "Feature on the arcade home" when editing a game to put it in the big card at the top. With nothing featured, the most played game is shown.

### Players and credits
Players can play as guests, or sign in to keep the **credits** they earn. They sign up with email and password, or with an app (Jazz ESL, ZVL...) using that app's identifier and an OTP the app sends. Apps can also send their signed-in players straight in with `POST /api/handoff`.

- **Earning:** active play time, finished matches, first plays, personal bests, daily visits and streaks, and goals players claim (“Play 5 matches”). All amounts, caps, happy-hour boosts and goals are set in **Admin → Economy**. Starter rewards are added by the migration.
- **Daily cap:** the most a player can earn a day (Admin → Economy → Settings). Days reset at midnight in `ECONOMY_TIMEZONE` (default `Asia/Karachi`).
- **Guests** see what they would have earned, with a “Sign in to keep them” prompt.
- **Converting:** players turn credits into an app's coins at the app's rate (Admin → API keys → Edit → Players and coins). TNZ Play calls the app's API; if it fails 3 times the credits are refunded. See **Admin → Conversions**.
- **Players:** search, see a wallet's history, add or remove credits, freeze or ban (Admin → Players).
- **One arcade and one wallet per app:** players from ESL see “ESL Arcade” (ESL’s logo, colours and only ESL’s games) and earn into an ESL wallet that only converts to ESL coins; ZVL works the same way. Email sign-ups get the normal TNZ Play and a TNZ wallet that converts to any app they link. Set each app’s look, games and optional own address in **Admin → API keys → Edit**.
- Coins or items inside a game stay inside that game.
- Apps: everything they need to build is in [`docs/APP-INTEGRATION.md`](docs/APP-INTEGRATION.md) (also at the end of `/docs`). To test without a real app, set `DEMO_APP=true` and point the app's URLs at `/api/demo-app/...` (code `123456`).

### Light and dark mode
Every page (arcade, admin, docs) has a light and a dark theme. It follows the device setting until the user taps the sun/moon button, then remembers the choice in that browser (`localStorage` key `gh-theme`). Colors live as CSS variables at the top of `public/css/arcade.css` and `public/css/admin.css` (`:root` = light, `html[data-theme="dark"]` = dark), so changing the accent green is a one-line edit in each file.

### Unity WebGL games
Upload with **Game type: Unity WebGL** (up to 100 MB zip, `GAMES_UNITY_MAX_ZIP_MB`). The upload checks that it's a real WebGL build (`Build/*.loader.js`) and records its compression. Unity files are served by Laravel at `/unity/{slug}/v{n}/...` with the headers Unity needs (`Content-Encoding: gzip|br`, `application/wasm`), so it works with `php artisan serve` and any host with no server config. Brotli builds only load over HTTPS. Raise PHP's `upload_max_filesize` and `post_max_size` (e.g. `110M` and `120M`) and `max_execution_time` for big uploads. Game developers: see section 7 of `docs/GAME-INTEGRATION.md` for the `.jslib` + C# script.

**Optional for heavy traffic:** let nginx serve Unity files directly instead of PHP:

```nginx
location ~ ^/unity/(.+\.js\.gz)$          { alias /var/www/game-hub/public/games/$1; types {} default_type application/javascript;   add_header Content-Encoding gzip; add_header Cache-Control "public, max-age=31536000, immutable"; }
location ~ ^/unity/(.+\.wasm\.gz)$        { alias /var/www/game-hub/public/games/$1; types {} default_type application/wasm;         add_header Content-Encoding gzip; add_header Cache-Control "public, max-age=31536000, immutable"; }
location ~ ^/unity/(.+\.(data|symbols\.json)\.gz)$ { alias /var/www/game-hub/public/games/$1; types {} default_type application/octet-stream; add_header Content-Encoding gzip; add_header Cache-Control "public, max-age=31536000, immutable"; }
# same three blocks with \.br$ and "Content-Encoding br" for Brotli builds
location ^~ /unity/ { alias /var/www/game-hub/public/games/; add_header Cache-Control "public, max-age=31536000, immutable"; }
```

### Thumbnails and banners
Images are saved in `storage/app/public/thumbs` and `storage/app/public/banners` and served by Laravel at `/media/...` (for example `/media/thumbs/abc.webp`). You **don't need** `php artisan storage:link`, so images work the same on Windows, shared hosting and production servers. Uploads may be PNG, JPG/JFIF, GIF, WebP, AVIF, SVG or BMP. The type is checked from the file's content (not its name), so AVIF works even on older PHP builds, and a fake image is rejected. Only image types are served, `../` paths are blocked, uploaded SVGs can't run scripts, and files are cached for a year (each upload gets a new random name).

### How plays and likes are counted
- **Plays:** every open of a launch link counts, and is recorded **per app** (the public arcade counts as its own source), so the dashboard shows plays by app. The same visitor (IP + browser) opening the same game again within 10 minutes counts once, so refreshes and retries don't inflate numbers. Admin previews never count.
- **Likes:** one like per visitor per game. On the arcade, the browser gets a 2-year cookie as its id. Through the API, the app sends its own user id as `user_ref`.
- Daily totals go to the `game_play_stats` table for the charts.

## 3. Folder layout

```
public/games/                   <- static game files, served as /games/...
├── sdk/bridge.js               <- shared bridge (edit once, every game gets it)
├── eon-dash/
│   ├── v1/index.html ...
│   └── v2/index.html ...       <- live version = games.current_version
storage/app/
├── game-uploads/{slug}/v{n}.zip (or .html)    <- original uploads
└── game-downloads/{slug}-v{n}-{hash}.zip     <- built for /download (auto, cached)
```

`sdk`, `admin`, `api`, `storage`, `play`, `games`, `unity`, `media`, `docs` and `game` can't be used as game slugs.

### Production (one domain)

`.env`:
```env
APP_URL=https://yourdomain.pk
APP_ENV=production
APP_DEBUG=false
CORS_ALLOWED_ORIGINS=https://jazzesl.com.pk,https://www.jazzesl.com.pk,https://zvictoryleague.pk
```

Add this to your normal Laravel nginx server block. It serves game files fast with caching and never runs PHP inside `/games`:

```nginx
# static game files (versioned folders -> long cache)
location ^~ /games/ {
    location ~ \.php$ { deny all; }
    location ^~ /games/sdk/ {
        add_header Cache-Control "public, max-age=300";
        add_header Access-Control-Allow-Origin "*";
        try_files $uri =404;
    }
    add_header Cache-Control "public, max-age=2592000, immutable";
    add_header Access-Control-Allow-Origin "*";
    try_files $uri =404;
}

gzip on;
gzip_types text/css application/javascript application/json image/svg+xml application/wasm;
```

On Apache (XAMPP/Laragon) nothing extra is needed: `public/.htaccess` already serves existing files directly.

**Behind a load balancer or Cloudflare (HTTPS):** set `protected $proxies = '*';` in `app/Http/Middleware/TrustProxies.php`, otherwise links may come out as `http://` instead of `https://`.

## 4. API

> **Full guide for app developers:** [`docs/API.md`](docs/API.md), also shown as a page at **`/docs`** on your server (with your real domain in every example). It covers loading games on web, Android, iOS, React Native and Flutter, game events, scores, and troubleshooting.

Every request needs the header `X-API-KEY: <key>`. Create keys in **Admin → API keys**, one per app.

**Game access:** a key can use **all games** (including future ones) or **only selected games** (Admin → API keys → Edit). Games the key can't use are left out of the list, and direct calls return `403`.

If a key has allowed websites, browser calls from other sites get `403`. Rate limit: 120 requests/minute per IP (`RouteServiceProvider`).

### How an app shows and loads games

1. **List the games this app may show:** `GET /api/games`
2. **When a user taps a game, get its link:** `GET /api/games/{slug}/launch?user_ref=<your user id>`
3. **Load `data.url`** in an `<iframe>` (web) or a WebView (mobile).

The link is signed for this app (and user) and expires, so request a fresh one each time a game is opened. Don't save it.

### `GET /api/games`
Optional: `?category=arcade`, `?sort=popular|new|liked`

```json
{
  "success": true,
  "data": [
    {
      "slug": "eon-dash",
      "name": "Eon Dash",
      "description": "Dash through time.",
      "category": "arcade",
      "orientation": "portrait",
      "featured": false,
      "thumbnail": "https://yourdomain.pk/media/thumbs/abc.webp",
      "banner": "https://yourdomain.pk/media/banners/def.webp",
      "version": 3,
      "single_file": false,
      "plays": 9310,
      "likes": 611,
      "launch_api": "https://yourdomain.pk/api/games/eon-dash/launch",
      "page_url": "https://yourdomain.pk/game/eon-dash",
      "content_url": "https://yourdomain.pk/api/games/eon-dash/content",
      "download_url": "https://yourdomain.pk/api/games/eon-dash/download"
    }
  ]
}
```

Each app gets only the fields ticked for its key in Admin → API keys → **Game API fields** (all of them unless you change it). `slug` and `name` are always sent. If a link is turned off for a key, its endpoint is off too: `/content`, `/download` or `/launch` answers `403`.

### `GET /api/games/{slug}`
Same fields plus `size_bytes` and `updated_at`. Add `?user_ref=123` to also get `"liked": true|false` for that user.

### `GET /api/games/{slug}/launch`
Optional: `?user_ref=923001234567` (your user id; plays are counted per user, and repeat opens within 10 minutes count once)

```json
{
  "success": true,
  "data": {
    "slug": "eon-dash",
    "name": "Eon Dash",
    "orientation": "portrait",
    "version": 3,
    "url": "https://yourdomain.pk/play/eon-dash?c=k3x9q2m7a1bc&u=923001234567&expires=1796080000&signature=6f1c…",
    "expires_in": 21600,
    "expires_at": "2026-12-01T02:00:00+05:00"
  }
}
```
An expired or changed link shows a small "This game link has expired" page instead of the game.

### `GET /api/games/{slug}/content`
HTML for `<iframe srcDoc>`. It includes a `<base href>`, so the game's own files (js, images, sounds) still load from `/games/...`.

```json
{ "success": true, "data": { "slug": "eon-dash", "version": 3, "single_file": false, "html": "<!DOCTYPE html>..." } }
```

### `GET /api/games/{slug}/download`
A zip file with the bridge included locally (`gamehub-bridge.js`), so it works offline in a mobile WebView.
Re-download only when `version` changes.

### `POST /api/games/{slug}/play`
Counts a play. Only needed for apps using `content` or `download`, because launch links count plays by themselves.
Body (optional): `{ "user_ref": "923001234567" }`

```json
{ "success": true, "counted": true, "plays": 9311 }
```
`counted: false` means the same user played this game in the last 10 minutes.

### `POST /api/games/{slug}/like`
Likes or unlikes for one of your app's users. Calling it again undoes the like.
Body: `{ "user_ref": "923001234567" }` (your own user id, phone number or similar)

```json
{ "success": true, "liked": true, "likes": 612 }
```

### Errors
```json
{ "success": false, "message": "Game not found." }       // 404 (unknown or hidden)
{ "success": false, "message": "Invalid API key." }      // 401
{ "success": false, "message": "This game is not allowed for this API key." }   // 403
```

### Which mode to use

| App | Use |
|---|---|
| React web app | `launch` link (simplest, works for every game) |
| Hide game URLs from public | `content_url` → `srcDoc` |
| Android / iOS WebView, offline | `download_url` |

---

## 5. Frontend

- **React component:** `docs/react/GamePlayer.jsx` (with a full example page at the bottom of the file)
- **For game developers:** `docs/GAME-INTEGRATION.md`

Flow in an app:

1. The app fetches the game from the hub.
2. The app calls **its own backend** `/challenge/start` (with the JWT) and gets `match_id`.
3. `<GamePlayer>` loads the game. The game sends `GAME_READY`, and the app replies `INIT`.
4. The game sends `GAME_OVER {score, passed}`.
5. The app sends the score to **its own backend** `/challenge/exit` (with the JWT), which validates it and adds coins.

The hub never sees users or coins. Scores come from the browser, so **every app's backend must still validate them** (time checks, caps, repeat-score checks).

### Iframe sandbox rules
- App on a **different domain** from the hub (e.g. jazzesl.com.pk embedding yourdomain.pk/play/...): `sandbox="allow-scripts allow-same-origin"` is safe. The game gets its own storage and can't touch your app.
- App on the **same domain** as the hub, or `srcDoc`: use **only** `allow-scripts`, otherwise the game could read your JWT.
  `bridge.js` gives these games an in-memory `localStorage` so they don't crash (high scores reset on reload).

`GamePlayer.jsx` picks the right sandbox automatically.

## 6. EngageTrax

Players and events go to EngageTrax (engagetrax.com), so you can see them on the dashboard and use them in campaigns.

- **TNZ Play (direct players):** put TNZ Play's keys from EngageTrax in `.env`: `ENGAGETRAX_WEB_KEY` and `ENGAGETRAX_SERVER_KEY`, then `php artisan config:clear`.
- **App arcades:** Admin → API keys → the app → **EngageTrax**. Use that app's own keys (ESL Arcade → the ESL app), so players join their existing profile. An arcade without keys uses TNZ Play's.
- **Who a player is:** in an app arcade, their number or id from the app (`923001234567`), sent as `identifier` and `phone`. In TNZ Play: `tnz_<public id>` plus their email.
- **In EngageTrax:** add the arcade's address (arcade.esportsleague.pk, or the app's own arcade address) to the website key's allowed sites.

| Event | From | Details |
|---|---|---|
| `page_view` | browser (automatic) | path |
| `arcade_game_opened`, `arcade_game_started` | browser | game, guest |
| `arcade_guest_game_played` | browser | game, credits they'd have earned |
| `arcade_signup_wall_shown` | browser | game (free play ran out) |
| `arcade_signin_clicked` | browser | from (the page) |
| `arcade_convert_started` | browser | credits, coins, app |
| `arcade_signup` | server | channel: email, otp or handoff |
| `arcade_login` | server | method: email, otp or handoff |
| `arcade_game_played` | server | game, seconds, score, counted, credits |
| `arcade_credits_earned` | server | credits, source (earn, bonus, claim), reason, balance |
| `arcade_credits_converted` | server | credits, coins, coin_name, to |
| `arcade_conversion_failed` | server | credits, coins, coin_name, to (the credits were refunded) |

Every arcade event starts with `arcade_`, so it never mixes with the app’s own events (ESL’s own `login` stays separate from `arcade_login`). Every event also has `arcade` (ESL Arcade, TNZ Play…). Server events are sent in one `/batch` call after the page has been sent, with a 3-second timeout, so EngageTrax never slows the arcade down. Problems are written to the Laravel log as `EngageTrax …`. Server events carry a `message_id` (`tx_…`, `play_…`, `cv_…`), so a retry is never counted twice.

## 7. Notes

- **Time zone:** everything shows Pakistan time: pages, admin, logs and the times in the API. `APP_TIMEZONE=Asia/Karachi` sets it for Laravel, and `DB_TIMEZONE=+05:00` for the MySQL session. MySQL keeps `timestamp` columns in UTC inside and shows them in the session's zone, so rows saved before the switch read correctly if your MySQL server was on UTC. Check with `SELECT @@global.time_zone, @@system_time_zone;`.

- **API key in the browser:** a React app sends its key from the browser, so it's visible to users. That's fine: the key only identifies the app, enables origin checks and rate limits, and can be regenerated. Games aren't secret data. If you want the key hidden, call the hub from your app's backend.
- **Updating bridge.js:** edit `public/games/sdk/bridge.js`. `/play` links pick it up right away (the URL has `?v=<file time>`), and download zips rebuild automatically because the zip name includes the bridge hash.
- **Games are trusted code:** they run on the same domain as the admin panel. Only upload games from your own team or partners you trust, and keep the admin panel login private. The admin preview uses a strict sandbox for this reason.
- **Admin preview and JSON files:** the preview's strict sandbox blocks a game from `fetch()`-ing its own `.json` files unless the server sends `Access-Control-Allow-Origin` for `/games/` (the nginx block above does). Opening the play link in a new tab always works.
- **Rollback:** on the game page, click **Make live** on an older version. It applies instantly with no re-upload.
