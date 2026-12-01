// GamePlayer.jsx — drop into any React app (Jazz ESL, ZVL...)
//
// Usage (launch link):
//   <GamePlayer game={game} url={launch.url} initData={{ user_name: 'Ali' }} onGameOver={handleGameOver} />
//
// Usage (srcDoc, html from /content):
//   <GamePlayer game={game} html={htmlFromApi} onGameOver={handleGameOver} />
//
// `game`   = one item from GET /api/games          (slug, name, orientation...)
// `url`    = data.url from GET /api/games/{slug}/launch  (signed, expires)

import { useEffect, useRef } from 'react';

export default function GamePlayer({
  game,
  url = null,           // launch link from /api/games/{slug}/launch
  html = null,          // or html from /content to use srcDoc instead
  initData = {},        // sent to the game on GAME_READY. NEVER put the JWT here.
  onReady,
  onStart,
  onGameOver,           // ({ score, passed, extra }) => {}
  onExit,
  style = {},
}) {
  const frameRef = useRef(null);

  // keep latest callbacks without re-binding the listener
  const cb = useRef({});
  cb.current = { initData, onReady, onStart, onGameOver, onExit };

  const send = (type, data) => {
    frameRef.current?.contentWindow?.postMessage(data ? { type, data } : { type }, '*');
  };

  useEffect(() => {
    const onMessage = (e) => {
      // only accept messages from OUR iframe (works for launch links and srcDoc)
      if (!frameRef.current || e.source !== frameRef.current.contentWindow) return;

      const d = e.data || {};
      if (d.source !== 'gamehub' || d.slug !== game.slug) return;

      switch (d.type) {
        case 'GAME_READY':
          send('INIT', cb.current.initData);
          cb.current.onReady?.();
          break;
        case 'GAME_START':
          cb.current.onStart?.();
          break;
        case 'GAME_OVER':
          cb.current.onGameOver?.({ score: d.score, passed: d.passed, extra: d.extra });
          break;
        case 'EXIT':
          cb.current.onExit?.();
          break;
        default:
          break;
      }
    };

    // pause game when user switches tab / minimizes
    const onVisibility = () => send(document.hidden ? 'PAUSE' : 'RESUME');

    window.addEventListener('message', onMessage);
    document.addEventListener('visibilitychange', onVisibility);
    return () => {
      window.removeEventListener('message', onMessage);
      document.removeEventListener('visibilitychange', onVisibility);
    };
  }, [game.slug]);

  const isPortrait = game.orientation !== 'landscape';

  // allow-same-origin is ONLY safe when the game host (yourdomain.pk/play/...) is a different domain from this app.
  // It lets the game use its own localStorage + load its json/fonts normally.
  // srcDoc (html) or same-domain games must stay strict, or they could read your JWT.
  const playOrigin = (() => { try { return new URL(url).origin; } catch { return null; } })();
  const sandbox = !html && playOrigin && playOrigin !== window.location.origin
    ? 'allow-scripts allow-same-origin allow-pointer-lock'
    : 'allow-scripts allow-pointer-lock';

  return (
    <iframe
      ref={frameRef}
      title={game.name}
      sandbox={sandbox}
      allow="autoplay; fullscreen"
      {...(html ? { srcDoc: html } : { src: url })}
      style={{
        width: '100%',
        aspectRatio: isPortrait ? '9 / 16' : '16 / 9',
        maxHeight: '100vh',
        border: 0,
        background: '#000',
        display: 'block',
        ...style,
      }}
    />
  );
}


/* ------------------------------------------------------------------
   Example page: start match on YOUR backend -> play -> submit score
   ------------------------------------------------------------------

import { useEffect, useState } from 'react';
import GamePlayer from './GamePlayer';
import api from './api';                 // your axios instance (adds JWT)
import { aesEncrypt } from './crypto';   // your existing encrypt helper

const HUB = 'https://yourdomain.pk';   // local: http://127.0.0.1:8000
const HUB_KEY = import.meta.env.VITE_GAMEHUB_KEY;

export default function PlayPage({ slug, userId }) {
  const [game, setGame] = useState(null);
  const [launch, setLaunch] = useState(null);
  const [match, setMatch] = useState(null);

  useEffect(() => {
    const hub = (path) => fetch(`${HUB}${path}`, { headers: { 'X-API-KEY': HUB_KEY } }).then((r) => r.json());

    // 1) game details (only works if this app's key is allowed to use the game)
    hub(`/api/games/${slug}`).then((res) => res.success && setGame(res.data));

    // 2) fresh signed link to load it, tied to this app + user
    hub(`/api/games/${slug}/launch?user_ref=${encodeURIComponent(userId)}`)
      .then((res) => res.success && setLaunch(res.data));

    // 3) start match on YOUR backend (JWT)
    api.post('/challenge/start', { game_slug: slug }).then((res) => setMatch(res.data));
  }, [slug, userId]);

  const handleGameOver = async ({ score, passed }) => {
    // 4) score -> YOUR backend. Encrypt here (key stays out of the game)
    const res = await api.post('/challenge/exit', {
      match_id: match.match_id,
      game_slug: slug,
      credits: aesEncrypt(String(score), match.match_key),
      is_passed: passed,
    });
    if (res.data.success) alert(`+${res.data.credits} coins`);
  };

  if (!game || !launch || !match) return <p>Loading…</p>;

  return <GamePlayer game={game} url={launch.url} initData={{ user_name: 'Player' }} onGameOver={handleGameOver} />;
}
------------------------------------------------------------------ */
