/*!
 * GameHub Bridge v1
 * Auto-added to every game's index.html on upload. Game devs DON'T include it themselves.
 *
 * In the game, call:
 *   GameBridge.start();                    // player pressed Play (optional)
 *   GameBridge.gameOver(score, passed);    // game ended  (REQUIRED)
 *   GameBridge.exit();                     // game's own close/back button (optional)
 *
 * Optional hooks the game can set:
 *   GameBridge.onInit   = function (data) {}   // data from the app (name, level...)
 *   GameBridge.onPause  = function () {}
 *   GameBridge.onResume = function () {}
 *   GameBridge.onMute   = function () {}     // optional: sound is muted automatically anyway
 *   GameBridge.onUnmute = function () {}
 *
 * If your game loads assets first and wants to say "ready" itself:
 *   GameBridge.autoReady = false;   ...later...   GameBridge.ready();
 *
 * Where events go:
 *   - inside an <iframe>      -> window.parent.postMessage(...)
 *   - native app WebView      -> GameHubAndroid / webkit.messageHandlers.gamehub /
 *                                ReactNativeWebView / GameHubFlutter (whichever the app registers)
 *   - plain browser tab       -> nowhere (game still plays)
 * Native apps send events in with:  GameBridge.receive({ type: 'PAUSE' })
 */
(function () {
  if (window.GameBridge) return;

  // In a strict sandbox (srcDoc / no allow-same-origin) localStorage throws.
  // Many games save high scores there, so give them an in-memory one instead of crashing.
  ['localStorage', 'sessionStorage'].forEach(function (name) {
    try {
      var s = window[name];
      s.setItem('__gh', '1');
      s.removeItem('__gh');
    } catch (err) {
      var mem = {};
      var fake = {
        getItem: function (k) { return Object.prototype.hasOwnProperty.call(mem, k) ? mem[k] : null; },
        setItem: function (k, v) { mem[k] = String(v); },
        removeItem: function (k) { delete mem[k]; },
        clear: function () { mem = {}; },
        key: function (i) { return Object.keys(mem)[i] || null; }
      };
      Object.defineProperty(fake, 'length', { get: function () { return Object.keys(mem).length; } });
      try { Object.defineProperty(window, name, { value: fake, configurable: true }); } catch (e2) {}
    }
  });

  var game = window.GAMEHUB_GAME || {};
  var inFrame = window.parent && window.parent !== window;

  // Native apps that open the launch link directly in a WebView (no iframe).
  // The app registers ONE of these; events go there instead of window.parent.
  function nativeTarget() {
    if (window.GameHubAndroid && typeof window.GameHubAndroid.postMessage === 'function') {
      return function (m) { window.GameHubAndroid.postMessage(JSON.stringify(m)); };          // Android addJavascriptInterface
    }
    if (window.webkit && window.webkit.messageHandlers && window.webkit.messageHandlers.gamehub) {
      return function (m) { window.webkit.messageHandlers.gamehub.postMessage(m); };          // iOS WKWebView
    }
    if (window.ReactNativeWebView && typeof window.ReactNativeWebView.postMessage === 'function') {
      return function (m) { window.ReactNativeWebView.postMessage(JSON.stringify(m)); };      // React Native WebView
    }
    if (window.GameHubFlutter && typeof window.GameHubFlutter.postMessage === 'function') {
      return function (m) { window.GameHubFlutter.postMessage(JSON.stringify(m)); };          // Flutter JavaScriptChannel
    }
    return null;
  }

  function send(type, payload) {
    var msg = { source: 'gamehub', type: type, slug: game.slug || null, version: game.version || null };
    if (payload) {
      for (var k in payload) {
        if (Object.prototype.hasOwnProperty.call(payload, k)) msg[k] = payload[k];
      }
    }

    if (inFrame) {
      // '*' because the game doesn't know which app embeds it. Never send secrets from the game.
      window.parent.postMessage(msg, '*');
      return;
    }

    var native = nativeTarget();
    if (native) {
      try { native(msg); } catch (e) {}
    }
    // opened directly in a browser tab: nothing to tell
  }

  // ------------------------------------------------------------
  // Generic mute: works for any game, no game code needed.
  // Keeps every Web Audio context (Phaser, Howler, Unity, PixiJS sound...)
  // and every <audio>/<video>, so MUTE can silence them all.
  // ------------------------------------------------------------
  var audioContexts = [];
  var knownMedia = [];   // every <audio>/<video> that played, also ones made with new Audio() and never added to the page
  var mutedMedia = [];
  var isMuted = false;

  ['AudioContext', 'webkitAudioContext'].forEach(function (name) {
    var Orig = window[name];
    if (typeof Orig !== 'function' || Orig.__gamehub) return;
    try {
      var Wrapped = function () {
        var ctx = Reflect.construct(Orig, arguments, new.target || Wrapped);
        audioContexts.push(ctx);
        var resume = ctx.resume;
        // games call resume() on the first tap; keep it silent while muted
        ctx.resume = function () { return isMuted ? Promise.resolve() : resume.apply(ctx, arguments); };
        if (isMuted) { try { ctx.suspend(); } catch (e) {} }
        return ctx;
      };
      Wrapped.prototype = Orig.prototype;
      Object.setPrototypeOf(Wrapped, Orig);
      Wrapped.__gamehub = true;
      window[name] = Wrapped;
    } catch (e) {}
  });

  try {
    var nativePlay = HTMLMediaElement.prototype.play;
    HTMLMediaElement.prototype.play = function () {
      if (!this.__gamehub) { this.__gamehub = true; knownMedia.push(this); }
      if (isMuted && !this.muted) { this.muted = true; mutedMedia.push(this); }
      return nativePlay.apply(this, arguments);
    };
  } catch (e) {}

  function setMuted(on) {
    isMuted = !!on;
    audioContexts.forEach(function (ctx) {
      try { on ? ctx.suspend() : ctx.resume(); } catch (e) {}
    });
    if (on) {
      var all = knownMedia.concat(Array.prototype.slice.call(document.querySelectorAll('audio, video')));
      all.forEach(function (m) {
        if (!m.muted) { m.muted = true; mutedMedia.push(m); }
      });
    } else {
      mutedMedia.forEach(function (m) { m.muted = false; });   // only the ones we muted
      mutedMedia = [];
    }
  }

  var readySent = false;

  var GameBridge = {
    version: 1,
    game: game,
    data: null,          // INIT data from the app
    autoReady: true,
    ended: false,

    onInit: null,
    onPause: null,
    onResume: null,
    onMute: null,
    onUnmute: null,

    ready: function () {
      if (readySent) return;
      readySent = true;
      send('GAME_READY');
    },

    start: function () {
      this.ended = false;
      send('GAME_START');
    },

    // score: number, passed: true/false, extra: optional object (level, time, moves...)
    gameOver: function (score, passed, extra) {
      if (this.ended) return; // ignore double calls for the same round
      this.ended = true;
      send('GAME_OVER', {
        score: Number(score) || 0,
        passed: passed ? 1 : 0,
        extra: extra || null
      });
    },

    exit: function () {
      send('EXIT');
    }
  };

  // Messages from the app: INIT, PAUSE, RESUME, MUTE, UNMUTE
  function handle(d) {
    d = d || {};
    if (typeof d === 'string') {
      try { d = JSON.parse(d); } catch (e) { return; }
    }

    toUnity(d);

    switch (d.type) {
      case 'INIT':
        GameBridge.data = d.data || {};
        if (typeof GameBridge.onInit === 'function') GameBridge.onInit(GameBridge.data);
        break;
      case 'PAUSE':
        if (typeof GameBridge.onPause === 'function') GameBridge.onPause();
        break;
      case 'RESUME':
        if (typeof GameBridge.onResume === 'function') GameBridge.onResume();
        break;
      case 'MUTE':
        setMuted(true);
        if (typeof GameBridge.onMute === 'function') GameBridge.onMute();
        break;
      case 'UNMUTE':
        setMuted(false);
        if (typeof GameBridge.onUnmute === 'function') GameBridge.onUnmute();
        break;
    }
  }

  // ------------------------------------------------------------
  // Unity WebGL
  // C# side calls these through a .jslib (see docs/GAME-INTEGRATION.md):
  //   GameBridge.gameOver(score, passed) / start() / exit()   -> app
  //   GameBridge.unityListen()  -> from now on app messages go to the
  //                                 "GameHub" GameObject: OnHubMessage(string json)
  // ------------------------------------------------------------
  GameBridge.unity = null;          // the unityInstance (found automatically)
  GameBridge.unityListening = false;

  function toUnity(d) {
    var u = GameBridge.unity;
    if (!u || !GameBridge.unityListening || typeof u.SendMessage !== 'function') return;
    if (['INIT', 'PAUSE', 'RESUME', 'MUTE', 'UNMUTE'].indexOf(d.type) === -1) return;
    try { u.SendMessage('GameHub', 'OnHubMessage', JSON.stringify(d)); } catch (e) {}
  }

  GameBridge.unityListen = function () {
    GameBridge.unityListening = true;
    if (GameBridge.data) toUnity({ type: 'INIT', data: GameBridge.data });  // INIT may have arrived while Unity was loading
  };

  // Unity's default/minimal templates load Build/<name>.loader.js with a <script> and call
  // createUnityInstance() in its onload. Wrap that call once to keep the unityInstance.
  function wrapCreateUnityInstance() {
    var orig = window.createUnityInstance;
    if (typeof orig !== 'function' || orig.__gamehub) return;
    var wrapped = function () {
      var p = orig.apply(this, arguments);
      if (p && typeof p.then === 'function') {
        p.then(function (instance) {
          GameBridge.unity = instance;
          if (GameBridge.unityListening && GameBridge.data) toUnity({ type: 'INIT', data: GameBridge.data });
        }, function () {});
      }
      return p;
    };
    wrapped.__gamehub = true;
    window.createUnityInstance = wrapped;
  }

  try {
    var nativeAppend = Node.prototype.appendChild;
    Node.prototype.appendChild = function (el) {
      try {
        if (el && el.tagName === 'SCRIPT' && !el.__gamehub && /(\.loader\.js|UnityLoader\.js)(\?|$)/i.test(el.src || '')) {
          el.__gamehub = true;
          var userOnload = el.onload;
          el.onload = function () {
            wrapCreateUnityInstance();
            if (typeof userOnload === 'function') return userOnload.apply(this, arguments);
          };
        }
      } catch (e) {}
      return nativeAppend.call(this, el);
    };
  } catch (e) {}

  // templates that include the loader as a normal <script src> tag
  window.addEventListener('DOMContentLoaded', wrapCreateUnityInstance);

  // web apps (iframe) talk with postMessage
  window.addEventListener('message', function (e) {
    if (e.source !== window.parent) return; // only listen to the app that embeds us
    handle(e.data);
  });

  // native apps call this from the WebView:  GameBridge.receive({ type: 'PAUSE' })
  GameBridge.receive = handle;
  GameBridge.isMuted = function () { return isMuted; };

  window.addEventListener('load', function () {
    if (GameBridge.autoReady) GameBridge.ready();
  });

  window.GameBridge = GameBridge;
})();
