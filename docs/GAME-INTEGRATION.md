# Game integration guide (for game developers)

Every game on Game Hub talks to the app that embeds it through **GameBridge**.
The hub adds `bridge.js` to your `index.html` automatically on upload. **Don't include it yourself.**

## 1. Required: report the score

Call this once when a round ends:

```js
GameBridge.gameOver(score, passed);          // score: number, passed: true/false
GameBridge.gameOver(score, passed, { level: 4, time: 87 });   // optional extra info
```

If a game never calls `GameBridge.gameOver`, the admin panel shows a **"no score"** warning.

## 2. Optional calls

```js
GameBridge.start();   // player tapped Play / Retry (starts a new round)
GameBridge.exit();    // your own close / back button
```

Call `start()` on every retry. A second `gameOver()` in the same round is ignored until `start()` is called again.

## 3. Optional hooks (the app → your game)

```js
GameBridge.onInit   = function (data) { /* e.g. data.user_name */ };
GameBridge.onPause  = function () { pauseGame(); };
GameBridge.onResume = function () { resumeGame(); };
GameBridge.onMute   = function () { muteAll(); };
GameBridge.onUnmute = function () { unmuteAll(); };
```

`GameBridge.data` also holds the INIT data after it arrives.

**Mute works without any code.** When the player taps mute, the bridge silences the game's Web Audio (Phaser, Howler, PixiJS, Unity) and every `<audio>`/`<video>`, including ones made with `new Audio()`. `onMute`/`onUnmute` are only needed if your game also wants to update its own sound icon.

## 4. Ready signal

The bridge sends `GAME_READY` on `window.load` automatically.
If your game loads big assets first and wants to say ready later:

```js
GameBridge.autoReady = false;   // at the top of your script
// ...after assets load:
GameBridge.ready();
```

## 5. Testing without an app

Open the game directly in a browser and it still works: bridge calls do nothing outside an iframe.
To see the messages, open the game page in the admin panel. The **Preview** box shows every event live and has Pause / Resume / Mute buttons.

## 6. Zip rules

- `index.html` in the root of the zip (or inside one top folder)
- Use **relative paths** for your files: `game.js`, `img/bg.png` (not `/game.js`)
- Allowed: html, js, css, json, images, audio, video, fonts, wasm
- Not allowed: php, .htaccess, exe, or other server files. The upload is rejected.
- Bundle every library inside the zip (Phaser etc.). **No CDN links.**
- HTML5: max 50 MB zip / 200 MB unzipped. Unity WebGL: max 100 MB zip / 500 MB unzipped (see section 7)

## 7. Unity WebGL games

Upload Unity games with **Game type: Unity WebGL**. Game Hub serves the build with the headers Unity needs (gzip or Brotli), so no server setup is required.

### Build settings

- **Build:** File → Build Settings → WebGL → Build. Zip the output folder (`index.html`, `Build/`, `TemplateData/`).
- **Template:** Default or Minimal both work. A custom template works too if it loads `Build/<name>.loader.js`.
- **Compression** (Player Settings → Publishing Settings):
  - **Gzip**: works everywhere. Recommended.
  - **Brotli**: smaller, but browsers only accept it over **HTTPS**, so it won't load on `http://127.0.0.1`.
  - **Disabled**, or **Decompression Fallback** on: works everywhere, and also inside offline app downloads.

### 1. Add the plugin: `Assets/Plugins/WebGL/GameHub.jslib`

```js
mergeInto(LibraryManager.library, {
  GameHubGameOver: function (score, passed) {
    if (window.GameBridge) window.GameBridge.gameOver(score, passed === 1);
  },
  GameHubStart: function () {
    if (window.GameBridge) window.GameBridge.start();
  },
  GameHubExit: function () {
    if (window.GameBridge) window.GameBridge.exit();
  },
  GameHubListen: function () {
    if (window.GameBridge) window.GameBridge.unityListen();
  }
});
```

### 2. Add this script to a GameObject named exactly `GameHub` in your first scene

```csharp
using System.Runtime.InteropServices;
using UnityEngine;

public class GameHub : MonoBehaviour
{
#if UNITY_WEBGL && !UNITY_EDITOR
    [DllImport("__Internal")] private static extern void GameHubGameOver(int score, int passed);
    [DllImport("__Internal")] private static extern void GameHubStart();
    [DllImport("__Internal")] private static extern void GameHubExit();
    [DllImport("__Internal")] private static extern void GameHubListen();
#endif

    public static GameHub Instance { get; private set; }

    void Awake()
    {
        if (Instance != null) { Destroy(gameObject); return; }
        Instance = this;
        DontDestroyOnLoad(gameObject);
#if UNITY_WEBGL && !UNITY_EDITOR
        GameHubListen();                 // start receiving app messages below
#endif
    }

    // ---- game -> app ----
    public static void RoundStarted()
    {
#if UNITY_WEBGL && !UNITY_EDITOR
        GameHubStart();
#endif
    }

    public static void GameOver(int score, bool passed)
    {
#if UNITY_WEBGL && !UNITY_EDITOR
        GameHubGameOver(score, passed ? 1 : 0);
#else
        Debug.Log($"[GameHub] GameOver score={score} passed={passed}");
#endif
    }

    public static void ExitGame()
    {
#if UNITY_WEBGL && !UNITY_EDITOR
        GameHubExit();
#endif
    }

    // ---- app -> game (called by the bridge with JSON) ----
    [System.Serializable] class HubMessage { public string type; }

    public void OnHubMessage(string json)
    {
        var msg = JsonUtility.FromJson<HubMessage>(json);
        switch (msg.type)
        {
            case "PAUSE":  Time.timeScale = 0; AudioListener.pause = true;  break;
            case "RESUME": Time.timeScale = 1; AudioListener.pause = false; break;
            case "MUTE":   AudioListener.volume = 0; break;
            case "UNMUTE": AudioListener.volume = 1; break;
            case "INIT":   /* json also has "data": { ... } from the app */ break;
        }
    }
}
```

### 3. Call it from your game

```csharp
GameHub.RoundStarted();                 // player tapped Play / Retry
GameHub.GameOver(finalScore, won);      // round ended (REQUIRED)
GameHub.ExitGame();                     // your own close button
```

The bridge finds the Unity instance automatically for the Default and Minimal templates. For a custom template that calls `createUnityInstance` in its own way, add one line after the instance is created:

```js
createUnityInstance(canvas, config).then(function (unityInstance) {
  if (window.GameBridge) GameBridge.unity = unityInstance;   // lets app messages reach C#
});
```

Game Hub's upload check looks for `GameBridge.gameOver` inside the build, including gzip builds. Brotli builds can't be checked, so they show "No score" even when the call is there. Test with the admin preview, where the event log shows `GAME_OVER` when it works.

## Message contract (for app developers)

| Message | Direction | Payload |
|---|---|---|
| `GAME_READY` | game → app | — |
| `INIT` | app → game | `{ data: {...} }` |
| `GAME_START` | game → app | — |
| `GAME_OVER` | game → app | `{ score, passed, extra }` |
| `EXIT` | game → app | — |
| `PAUSE` / `RESUME` | app → game | — |
| `MUTE` / `UNMUTE` | app → game | — |

Every game → app message also has `source: "gamehub"`, `slug` and `version`.
