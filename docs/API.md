# Game Hub API

This guide is for developers of apps that show Game Hub games: web apps, Android, iOS, React Native and Flutter.

Game Hub stores the games. Your app asks which games it may show, gets a link for the game a user picks, and loads that link. Scores come back to your app as events, and your own backend decides any rewards.

---

## Contents

1. [How it works](#how-it-works)
2. [Authentication](#authentication)
3. [Responses and errors](#responses-and-errors)
4. [Quick start](#quick-start)
5. [Endpoints](#endpoints)
6. [Loading a game](#loading-a-game)
7. [Game events](#game-events)
8. [Scores and rewards](#scores-and-rewards)
9. [Plays and likes](#plays-and-likes)
10. [Good practice](#good-practice)
11. [Troubleshooting](#troubleshooting)
12. [App integration: players, OTP and coins](#app-integration-players-otp-and-coins) — also in `docs/APP-INTEGRATION.md`

---

## How it works

```
 Your app                                  Game Hub
 ────────                                  ────────
 1. GET /api/games            ───────────▶  games this app may show
 2. user taps a game
    GET /api/games/{slug}/launch ────────▶  signed link for this app + user
 3. load data.url in iframe / WebView ───▶  the game plays
 4. game sends GAME_OVER {score} ◀────────  (from inside the game)
 5. your app sends the score to YOUR backend, which decides rewards
```

- **Base URL:** `https://yourdomain.pk`. Every path below starts from it.
- All endpoints return JSON except `/download`, which returns a zip file.
- Every JSON response has a `success` key that is `true` or `false`.

---

## Authentication

Send your app's key in a header on every request:

```
X-API-KEY: 8955b69088ac504b771dcedc39d3eec718ad0c2fac1f3ec5
```

Keys are created by the Game Hub admin under **Admin → API keys**, one per app. Ask the admin for yours.

### What a key controls

| Setting | Effect |
|---|---|
| **Game access** | The key can use **all games** (including future ones) or **only selected games**. Other games are left out of the list and return `403`. |
| **Allowed websites** | If set, browser requests from any other website get `403`. Leave it empty for mobile apps and server-to-server calls. |
| **On / off** | A key that is turned off gets `401`, and game links made with it stop working. |

### Keep the key on your server if you can

The safest setup: **your backend** calls Game Hub with the key and passes the game list and launch link to your frontend. The key never reaches the browser or the app package.

Calling from the browser also works (CORS is enabled). The key is then visible to users, which is acceptable because it can only read games and count plays, but set **Allowed websites** on that key.

---

## Responses and errors

**Success**

```json
{ "success": true, "data": { } }
```

**Errors**

| Status | When | Body |
|---|---|---|
| `401` | No `X-API-KEY` header | `{ "success": false, "message": "API key missing." }` |
| `401` | Wrong key, or key turned off | `{ "success": false, "message": "Invalid API key." }` |
| `403` | Browser request from a website not in the key's list | `{ "success": false, "message": "Origin not allowed for this API key." }` |
| `403` | This key may not use this game | `{ "success": false, "message": "This game is not allowed for this API key." }` |
| `404` | No such game, or the game is hidden | `{ "success": false, "message": "Game not found." }` |
| `422` | A parameter is invalid (e.g. `user_ref` missing on `/like`) | `{ "message": "...", "errors": { "user_ref": ["..."] } }` |
| `429` | More than 120 requests a minute from one IP | `{ "message": "Too Many Attempts." }` |

---

## Quick start

```bash
# 1) games this app may show
curl https://yourdomain.pk/api/games \
  -H "X-API-KEY: YOUR_KEY"

# 2) link to load one game, for one of your users
curl "https://yourdomain.pk/api/games/eon-dash/launch?user_ref=923001234567" \
  -H "X-API-KEY: YOUR_KEY"

# 3) open data.url from step 2 in an iframe or WebView
```

---

## Endpoints

| Method | Path | What it does |
|---|---|---|
| GET | `/api/games` | List the games this app may show |
| GET | `/api/games/{slug}` | One game's details |
| GET | `/api/games/{slug}/launch` | **Signed link to load the game** |
| GET | `/api/games/{slug}/content` | The game's HTML, for `<iframe srcdoc>` |
| GET | `/api/games/{slug}/download` | The game as a zip, for offline WebViews |
| POST | `/api/games/{slug}/play` | Count a play (only for `content` / `download`) |
| POST | `/api/games/{slug}/like` | Like or unlike for one of your users |

`{slug}` is the game's id in links, such as `eon-dash`. It never changes.

### GET /api/games

The games this key may show. Hidden games and games without an upload are never included.

**Query parameters (all optional)**

| Name | Values | Default |
|---|---|---|
| `category` | e.g. `arcade`, `puzzle` | all categories |
| `sort` | `popular` (most plays), `new` (newest), `liked` (most likes) | the admin's order |

**Response**

```json
{
  "success": true,
  "data": [
    {
      "slug": "eon-dash",
      "name": "Eon Dash",
      "description": "Dash through time and dodge the walls.",
      "category": "arcade",
      "orientation": "portrait",
      "featured": false,
      "thumbnail": "https://yourdomain.pk/media/thumbs/Xa81...k2.webp",
      "banner": "https://yourdomain.pk/media/banners/Pq7...c9.webp",
      "version": 3,
      "single_file": false,
      "engine": "html5",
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

| Field | Meaning |
|---|---|
| `orientation` | `portrait` or `landscape`. Size your player for it (9:16 or 16:9). |
| `thumbnail` | Square image, or `null`. Show a placeholder when `null`. |
| `banner` | Wide image (about 16:9), or `null` |
| `version` | Goes up on every new upload. Use it to refresh caches and offline copies. |
| `single_file` | `true` when the whole game is one HTML file. |
| `engine` | `html5` or `unity`. Unity games are bigger and take longer to load, so show a loading state. |
| `launch_api` | Call this (with your key) to get the link that loads the game. |
| `page_url` | The game's public page on the Game Hub arcade, if you want to link to it. |

Your key may be set to get only some of these fields; `slug` and `name` are always there. Treat any other field as optional.

### GET /api/games/{slug}

The same fields as the list, plus:

| Field | Meaning |
|---|---|
| `size_bytes` | Size of the game files |
| `updated_at` | When the live version was uploaded (ISO 8601) |
| `liked` | Only if you pass `?user_ref=...`: whether that user liked the game |

### GET /api/games/{slug}/launch

**The link that loads the game.** Call it each time a user opens a game.

**Query parameters**

| Name | Required | Meaning |
|---|---|---|
| `user_ref` | No, but recommended | Your id for the user (user id, MSISDN, etc., up to 100 characters). Plays are counted per user. |

**Response**

```json
{
  "success": true,
  "data": {
    "slug": "eon-dash",
    "name": "Eon Dash",
    "orientation": "portrait",
    "version": 3,
    "url": "https://yourdomain.pk/play/eon-dash?c=k3x9q2m7a1bc&expires=1796080000&u=923001234567&signature=043224ae3f6d…",
    "expires_in": 21600,
    "expires_at": "2026-12-01T03:50:00+05:00"
  }
}
```

About the link:

- It works for **6 hours** (`expires_in` is in seconds). Get a new one each time a game is opened, and don't store it.
- It is tied to **your app, this game and this user**. Changing any part of it breaks it.
- It stops working at once if your key is turned off or loses access to the game.
- A broken or expired link shows a short "This game link has expired" page instead of the game.
- Opening it counts a **play** for your app. The same user opening the same game again within 10 minutes counts once.

### GET /api/games/{slug}/content

The game's HTML, for `<iframe srcdoc="...">`. It contains a `<base>` tag so the game's own files still load from Game Hub. Use this only if you can't use the launch link; it doesn't count plays (see [POST /play](#post-apigamesslugplay)).

```json
{
  "success": true,
  "data": { "slug": "eon-dash", "version": 3, "single_file": false, "html": "<!DOCTYPE html><html>..." }
}
```

### GET /api/games/{slug}/download

The game as a **zip file**, for apps that ship games offline in a WebView. For Unity games this only works offline if the build used **Decompression Fallback** or no compression, because gzip/Brotli files need server headers. `index.html` inside the zip already includes the bridge (`gamehub-bridge.js`), so events work offline. Download again only when `version` changes, then call [POST /play](#post-apigamesslugplay) when a user opens it.

### POST /api/games/{slug}/play

Counts a play. **Only needed for `content` or `download`**, because launch links count plays automatically.

**Body (JSON, optional):** `{ "user_ref": "923001234567" }`

```json
{ "success": true, "counted": true, "plays": 9311 }
```

`counted: false` means this user already played this game in the last 10 minutes, so the play wasn't counted again.

### POST /api/games/{slug}/like

Likes the game for one of your users, or removes the like if they already liked it.

**Body (JSON, required):** `{ "user_ref": "923001234567" }`

```json
{ "success": true, "liked": true, "likes": 612 }
```

To show the heart's current state, call `GET /api/games/{slug}?user_ref=...` and read `liked`.

---

## Loading a game

Use `data.url` from the launch call. Make the player 9:16 for `portrait` games and 16:9 for `landscape`.

**Unity games** (`engine: "unity"`) load the same way. They're heavier: expect a few seconds of loading, and on Android turn on hardware acceleration for the WebView's activity. Unity also needs WebGL, which every current Android and iOS WebView has.

### Web (iframe)

```html
<iframe id="game"
        src="LAUNCH_URL"
        sandbox="allow-scripts allow-same-origin allow-pointer-lock"
        allow="autoplay; fullscreen; gamepad"
        style="width: 100%; aspect-ratio: 9 / 16; border: 0;"></iframe>

<script>
  var frame = document.getElementById('game');

  window.addEventListener('message', function (e) {
    if (e.source !== frame.contentWindow) return;          // only our game
    var msg = e.data || {};
    if (msg.source !== 'gamehub') return;

    if (msg.type === 'GAME_READY') {
      frame.contentWindow.postMessage({ type: 'INIT', data: { user_name: 'Ali' } }, '*');
    }
    if (msg.type === 'GAME_OVER') {
      console.log('score', msg.score, 'passed', msg.passed);
    }
  });

  // pause when the tab is hidden
  document.addEventListener('visibilitychange', function () {
    frame.contentWindow.postMessage({ type: document.hidden ? 'PAUSE' : 'RESUME' }, '*');
  });
</script>
```

**Sandbox rule:** `allow-same-origin` is safe only when Game Hub runs on a **different domain** from your app. If they share a domain, use `sandbox="allow-scripts allow-pointer-lock"`, otherwise the game could read your app's login token.

**React:** use the ready-made component in `docs/react/GamePlayer.jsx`. It handles the messages, pausing and the sandbox rule:

```jsx
<GamePlayer game={game} url={launch.url} onGameOver={({ score, passed }) => submitScore(score, passed)} />
```

### Android (WebView)

```kotlin
webView.settings.javaScriptEnabled = true
webView.settings.domStorageEnabled = true                  // games save progress here
webView.settings.mediaPlaybackRequiresUserGesture = false  // game sounds

webView.addJavascriptInterface(object {
    @JavascriptInterface
    fun postMessage(json: String) {                        // called by the game
        val msg = JSONObject(json)
        when (msg.getString("type")) {
            "GAME_READY" -> runOnUiThread {
                webView.evaluateJavascript("GameBridge.receive({type:'INIT', data:{user_name:'Ali'}})", null)
            }
            "GAME_OVER" -> {
                val score = msg.getInt("score")
                val passed = msg.getInt("passed") == 1
                runOnUiThread { onGameOver(score, passed) }
            }
            "EXIT" -> runOnUiThread { finish() }
        }
    }
}, "GameHubAndroid")                                       // this exact name

webView.loadUrl(launchUrl)

// in onPause / onResume
webView.evaluateJavascript("GameBridge.receive({type:'PAUSE'})", null)
webView.evaluateJavascript("GameBridge.receive({type:'RESUME'})", null)
```

### iOS (WKWebView)

```swift
class GameViewController: UIViewController, WKScriptMessageHandler {
    var webView: WKWebView!
    var launchUrl: String = ""

    override func viewDidLoad() {
        super.viewDidLoad()
        let config = WKWebViewConfiguration()
        config.userContentController.add(self, name: "gamehub")   // this exact name
        config.allowsInlineMediaPlayback = true
        config.mediaTypesRequiringUserActionForPlayback = []

        webView = WKWebView(frame: view.bounds, configuration: config)
        webView.autoresizingMask = [.flexibleWidth, .flexibleHeight]
        view.addSubview(webView)
        webView.load(URLRequest(url: URL(string: launchUrl)!))
    }

    // called by the game
    func userContentController(_ controller: WKUserContentController, didReceive message: WKScriptMessage) {
        guard let msg = message.body as? [String: Any], let type = msg["type"] as? String else { return }
        if type == "GAME_OVER" {
            let score = msg["score"] as? Int ?? 0
            let passed = (msg["passed"] as? Int ?? 0) == 1
            onGameOver(score: score, passed: passed)
        }
    }

    func pauseGame() { webView.evaluateJavaScript("GameBridge.receive({type:'PAUSE'})") }
}
```

### React Native (react-native-webview)

```jsx
<WebView
  ref={webRef}
  source={{ uri: launch.url }}
  javaScriptEnabled
  domStorageEnabled
  mediaPlaybackRequiresUserAction={false}
  onMessage={(e) => {
    const msg = JSON.parse(e.nativeEvent.data);
    if (msg.type === 'GAME_OVER') onGameOver(msg.score, msg.passed === 1);
  }}
/>

// pause
webRef.current.injectJavaScript("GameBridge.receive({type:'PAUSE'}); true;");
```

### Flutter (webview_flutter)

```dart
final controller = WebViewController()
  ..setJavaScriptMode(JavaScriptMode.unrestricted)
  ..addJavaScriptChannel('GameHubFlutter', onMessageReceived: (m) {   // this exact name
    final msg = jsonDecode(m.message);
    if (msg['type'] == 'GAME_OVER') onGameOver(msg['score'], msg['passed'] == 1);
  })
  ..loadRequest(Uri.parse(launchUrl));

// pause
controller.runJavaScript("GameBridge.receive({type:'PAUSE'})");
```

---

## Game events

Every game runs **GameBridge**, which Game Hub adds automatically. It sends the same events in every app, through `postMessage` on the web or the named handler in native apps.

### From the game to your app

Every event has `source: "gamehub"`, the game's `slug` and `version`, plus:

| `type` | Extra fields | When |
|---|---|---|
| `GAME_READY` | — | The game has loaded. Send `INIT` now. |
| `GAME_START` | — | The player started a round (also on retry). |
| `GAME_OVER` | `score` (number), `passed` (`1` or `0`), `extra` (object or `null`) | A round ended. Sent once per round. |
| `EXIT` | — | The player pressed the game's own close or back button. |

Example:

```json
{ "source": "gamehub", "type": "GAME_OVER", "slug": "eon-dash", "version": 3, "score": 1840, "passed": 1, "extra": { "level": 4 } }
```

`extra` is game-specific. Some games add details such as the level, time played or a replay receipt.

### From your app to the game

| `type` | Data | Effect |
|---|---|---|
| `INIT` | `data`: any object, e.g. `{ "user_name": "Ali" }` | Passes info to the game. Never send tokens or keys. |
| `PAUSE` / `RESUME` | — | Pause when your app goes to the background or a popup opens. |
| `MUTE` / `UNMUTE` | — | Follow your app's sound setting. Works on every game: the bridge silences its audio itself. |

Web: `frame.contentWindow.postMessage({ type: 'PAUSE' }, '*')`. Native: `GameBridge.receive({ type: 'PAUSE' })`.

Games handle `INIT`, `PAUSE` and the others only if their developer added support, so sending one to a game that ignores it is harmless.

---

## Scores and rewards

1. The game sends `GAME_OVER { score, passed }` to your app.
2. Your app sends the score **to your own backend**, together with your user's login token and your own match id.
3. **Your backend** checks the score and decides any coins or rewards.

This is for games your app loads itself. Separately, players who play **on TNZ Play** earn TNZ credits there and can convert them into your coins — see [App integration](#app-integration-players-otp-and-coins).

> **Never trust a score as-is.** It comes from the player's device, and anyone can fake the message. Check it on your backend: minimum play time, a cap per match, a daily cap, and a flag for the same score repeating. If a game sends a replay `receipt` in `extra`, your backend can replay it to verify the score.

---

## Plays and likes

| | Counted when | Repeats |
|---|---|---|
| **Play** | A launch link is opened, or `POST /play` is called | Same user + same game within 10 minutes = 1 play |
| **Like** | `POST /like` with a `user_ref` | One like per user per game; calling again removes it |

- Plays are recorded **per app**, and the Game Hub dashboard shows plays by app.
- Each app's `user_ref` values are kept separate. User `123` in your app is a different person from user `123` in another app.
- `plays` and `likes` in responses are totals across all apps and the public arcade.

---

## Good practice

- **Cache `GET /api/games`** for a few minutes. It changes only when games are uploaded or edited.
- **Never cache launch links.** Get a fresh one each time a game opens.
- Use `version` to know when to refresh offline downloads or cached thumbnails.
- Show games in the list order you receive (or pass `sort`). The admin controls the default order.
- Size the player by `orientation`, and give it a full-screen option on phones.
- Pause the game when your app goes to the background.
- Handle `EXIT` by closing your player screen.

---

## Troubleshooting

| You see | Cause | Fix |
|---|---|---|
| `401 API key missing.` | No header | Send `X-API-KEY` on every request. |
| `401 Invalid API key.` | Wrong key, or key turned off or regenerated | Ask the admin for the current key. |
| `403 Origin not allowed…` | Browser call from a site not in the key's list | Ask the admin to add your website, or call from your backend. |
| `403 This game is not allowed…` | The key is limited to selected games | Ask the admin to allow the game for your key. |
| `404 Game not found.` | Wrong slug, or the game is hidden | Use slugs from `GET /api/games`. |
| "This game link has expired" in the player | The link is older than 6 hours, or was changed | Call `/launch` again when the game opens. |
| "This game is not available in this app" | Your key was turned off or lost access after the link was made | Check with the admin. |
| No `GAME_OVER` events | That game doesn't report scores yet | Ask the admin. The admin panel shows "No score" for such games. |
| No events in a native app | Handler name doesn't match | Use exactly `GameHubAndroid`, `gamehub` (iOS), `ReactNativeWebView` or `GameHubFlutter`. |
| CORS error in the browser | Calling from a site not in `CORS_ALLOWED_ORIGINS` on the server | Ask the admin to add your site, or call from your backend. |

---

*Questions or a new key: contact the Game Hub admin.*
