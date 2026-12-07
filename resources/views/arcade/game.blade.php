@extends('layouts.arcade')

@section('title', $game->name)
@section('description', $game->description ? Str::limit($game->description, 150) : 'Play ' . $game->name . ' free in your browser.')

@section('content')
<div class="wrap game-page">

    <div class="game-layout">
        <section aria-label="Play {{ $game->name }}">
            <div class="stage {{ $game->orientation }}" id="stage">
                {{-- Games are your own trusted uploads, so they may keep high scores in their own storage --}}
                <iframe id="game-frame"
                        src="{{ $playUrl }}"
                        title="{{ $game->name }}"
                        sandbox="allow-scripts allow-same-origin allow-pointer-lock"
                        allow="autoplay; fullscreen; gamepad"
                        allowfullscreen></iframe>

                {{-- controls inside the game box (also visible in full screen) --}}
                <div class="stage-controls" role="toolbar" aria-label="Game controls">
                    <button type="button" class="sc-btn" id="sc-restart" title="Restart" aria-label="Restart game">
                        @include('partials.icon', ['name' => 'reload', 'size' => 18])
                    </button>
                    <button type="button" class="sc-btn" id="sc-mute" title="Mute" aria-label="Mute sound" aria-pressed="false">
                        <span class="when-on">@include('partials.icon', ['name' => 'volume', 'size' => 19])</span>
                        <span class="when-off">@include('partials.icon', ['name' => 'volume-off', 'size' => 19])</span>
                    </button>
                    <button type="button" class="sc-btn sc-like" id="sc-like" title="{{ $liked ? 'Liked' : 'Like' }}"
                            aria-label="Like this game" aria-pressed="{{ $liked ? 'true' : 'false' }}">
                        @include('partials.icon', ['name' => 'heart', 'size' => 18])
                    </button>
                    <button type="button" class="sc-btn" id="sc-full" title="Full screen" aria-label="Full screen">
                        <span class="when-on">@include('partials.icon', ['name' => 'expand', 'size' => 18])</span>
                        <span class="when-off">@include('partials.icon', ['name' => 'shrink', 'size' => 18])</span>
                    </button>
                </div>
            </div>
        </section>

        {{-- thin side column: icon, name, stats, buttons, about --}}
        <aside class="details">
            <a class="crumb" href="{{ route('home') }}">@include('partials.icon', ['name' => 'back', 'size' => 16]) All games</a>

            <header class="side-head">
                <div class="app-icon">
                    @if ($game->thumbnail_url)
                        <img src="{{ $game->thumbnail_url }}" alt="">
                    @else
                        <span class="fallback hue-{{ $game->id % 5 }}" aria-hidden="true">{{ Str::upper(Str::substr($game->name, 0, 1)) }}</span>
                    @endif
                </div>
                <div class="app-title">
                    <h1>{{ $game->name }}</h1>
                    @if ($game->category)
                        <a class="cat" href="{{ route('home', ['category' => $game->category]) }}">{{ Str::title($game->category) }}</a>
                    @endif
                </div>
            </header>

            @if ($guestLeft !== null)
                <p class="guest-left">Free play left today: <b id="guest-left">{{ (int) ceil($guestLeft / 60) }} min</b>.
                    <a href="{{ route('player.login') }}?next={{ rawurlencode('/game/' . $game->slug) }}">Sign up</a> to play as much as you like.</p>
            @endif

            <div class="stats-row">
                <div><b>{{ \App\Models\Game::shortNumber($game->plays_count) }}</b><span>Plays</span></div>
                <div><b id="like-count">{{ \App\Models\Game::shortNumber($game->likes_count) }}</b><span>Likes</span></div>
                <div><b>{{ $game->orientation === 'landscape' ? 'Landscape' : 'Portrait' }}</b><span>Screen</span></div>
            </div>

            <div class="side-actions">
                <button class="btn btn-primary" type="button" id="btn-fullscreen">@include('partials.icon', ['name' => 'expand', 'size' => 16]) Full screen</button>
                <button class="btn btn-like" type="button" id="btn-like"
                        aria-pressed="{{ $liked ? 'true' : 'false' }}"
                        data-url="{{ route('arcade.like', $game->slug) }}">
                    @include('partials.icon', ['name' => 'heart', 'size' => 16])
                    <span id="like-label">{{ $liked ? 'Liked' : 'Like' }}</span>
                </button>
            </div>

            <div class="score" id="score" role="status" aria-live="polite">
                <span>Your last score</span>
                <b id="score-value">0</b>
            </div>

            <h2>About this game</h2>
            <p class="desc">{{ $game->description ?: 'No description yet.' }}</p>

            @if ($live)
                <dl class="facts">
                    <dt>Updated</dt>
                    <dd>{{ $live->created_at?->format('j M Y') }}</dd>
                    @if ($live->engine === 'unity')
                        <dt>Made with</dt>
                        <dd>Unity</dd>
                    @endif
                </dl>
            @endif
        </aside>
    </div>

    @if ($more->count())
        <section aria-label="More games">
            <div class="section-head"><h2>Play next</h2></div>
            <div class="grid">
                @foreach ($more as $m)
                    @include('arcade._card', ['game' => $m])
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection

@push('scripts')
<div class="toast" id="credit-toast" role="status" aria-live="polite" hidden></div>
<div class="cv-modal is-open" id="signup-wall" role="dialog" aria-modal="true" aria-labelledby="signup-wall-title" hidden>
    <div class="cv-dialog cv-ok">
        <div class="cv-badge" aria-hidden="true">@include('partials.icon', ['name' => 'coin', 'size' => 30])</div>
        <h2 id="signup-wall-title">Sign up to keep playing</h2>
        <p class="muted">Your free play for today is over. Sign up, it’s free, to keep playing and keep the credits you earn.</p>
        <div class="cv-actions" style="display: grid; gap: 8px; margin-top: 16px;">
            <a class="btn btn-primary btn-lg btn-block" href="{{ route('player.login') }}?next={{ rawurlencode('/game/' . $game->slug) }}">Sign up</a>
            <a class="btn btn-outline btn-block" href="{{ route('home') }}">Back to games</a>
        </div>
    </div>
</div>
<script>
    // ---- credits: one session per match (load / restart -> start, game over -> end) ----
    window.ghSessions = (function () {
        var slug = @json($game->slug);
        var urls = { start: @json(route('session.start')), base: @json(url('session')),
                     login: @json(route('player.login') . '?next=' . rawurlencode('/game/' . $game->slug)) };
        var guestLeft = @json($guestLeft);   // seconds of free play left, null = no limit
        var token = document.querySelector('meta[name="csrf-token"]').content;
        var current = null, timer = null, toastTimer = null;

        function post(url, body) {
            return fetch(url, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'Content-Type': 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify(body || {})
            }).then(function (r) { return r.json(); });
        }

        function toast(html) {
            var el = document.getElementById('credit-toast');
            el.innerHTML = html;
            el.hidden = false;
            el.classList.remove('show'); void el.offsetWidth; el.classList.add('show');
            clearTimeout(toastTimer);
            toastTimer = setTimeout(function () { el.classList.remove('show'); setTimeout(function () { el.hidden = true; }, 300); }, 6000);
        }
        function esc(t) { var d = document.createElement('div'); d.textContent = t == null ? '' : t; return d.innerHTML; }
        function coin() { return '<span class="toast-coin" aria-hidden="true"></span>'; }

        function showBalance(balance) {
            var b = document.getElementById('wallet-balance');
            if (b && balance != null) b.textContent = Intl.NumberFormat('en', { notation: 'compact' }).format(balance);
        }

        function showResult(res) {
            if (!res || !res.success) return;
            showBalance(res.balance);
            var total = (res.awards || []).reduce(function (s, a) { return s + a.credits; }, 0);
            if (res.signed_in && total > 0) {
                toast(coin() + '<b>+' + total + ' credits</b><span>' + res.awards.map(function (a) { return esc(a.label); }).join(' · ') + '</span>'
                    + (res.nudge ? '<em>' + esc(res.nudge) + '</em>' : ''));
            } else if (res.signed_in && res.nudge) {
                toast('<span>' + esc(res.nudge) + '</span>');
            } else if (!res.signed_in && res.preview_total != null) {
                showBalance(res.preview_total);
            }
            if (!res.signed_in) ghTrack('guest_game_played', { game: slug, credits: res.preview || 0 });
            if (!res.signed_in && res.preview > 0) {
                toast(coin() + '<b>You’d have earned ' + res.preview + ' credits</b><a href="' + urls.login + '">Sign in to keep them</a>');
            }
        }

        // free play is over: stop the game and ask them to sign up
        function askSignup() {
            if (document.getElementById('signup-wall').hidden) ghTrack('signup_wall_shown', { game: slug });
            stop(null);
            var frame = document.getElementById('game-frame');
            if (frame) frame.src = 'about:blank';
            document.getElementById('signup-wall').hidden = false;
        }

        function beat() {
            if (current && !document.hidden) post(urls.base + '/' + current + '/beat').then(function (res) {
                if (res && res.signup) askSignup();
            }).catch(function () {});
        }

        // show the minutes left, counting down while the tab is open
        var left = document.getElementById('guest-left');
        if (left && guestLeft !== null) {
            setInterval(function () {
                if (document.hidden || !current) return;
                guestLeft = Math.max(0, guestLeft - 1);
                left.textContent = Math.ceil(guestLeft / 60) + ' min';
                if (guestLeft === 0) askSignup();
            }, 1000);
        }

        ghTrack('game_opened', { game: slug, guest: {{ auth('player')->check() ? 'false' : 'true' }} });

        function start() {
            stop(null);   // a new load ends the previous match without a score
            post(urls.start, { game: slug }).then(function (res) {
                if (res.signup) { askSignup(); return; }
                if (!res.success) return;
                current = res.session;
                timer = setInterval(beat, 15000);
                ghTrack('game_started', { game: slug });
                if (res.awards && res.awards.length) showResult({ success: true, signed_in: true, awards: res.awards, balance: res.balance });
            }).catch(function () {});
        }

        function stop(score) {
            if (!current) return;
            var id = current;
            current = null;
            clearInterval(timer);
            post(urls.base + '/' + id + '/end', { score: score }).then(function (res) {
                if (score !== null) showResult(res);
            }).catch(function () {});
        }

        // leaving the page: send the end with sendBeacon so it still arrives
        window.addEventListener('pagehide', function () {
            if (!current) return;
            var data = new FormData();
            data.append('_token', token);
            navigator.sendBeacon(urls.base + '/' + current + '/end', data);
            current = null;
        });

        return { start: start, end: stop };
    })();

    (function () {
        var frame = document.getElementById('game-frame');
        var stage = document.getElementById('stage');
        var slug = @json($game->slug);

        function send(type, data) {
            frame.contentWindow && frame.contentWindow.postMessage(data ? { type: type, data: data } : { type: type }, '*');
        }

        // ---- full screen (header button + button in the game box) ----
        function toggleFullscreen() {
            if (document.fullscreenElement || document.webkitFullscreenElement) {
                (document.exitFullscreen || document.webkitExitFullscreen).call(document);
                return;
            }
            var req = stage.requestFullscreen || stage.webkitRequestFullscreen;
            if (req) req.call(stage);
        }
        document.getElementById('btn-fullscreen').addEventListener('click', toggleFullscreen);
        document.getElementById('sc-full').addEventListener('click', toggleFullscreen);
        function onFullscreenChange() {
            var on = !!(document.fullscreenElement || document.webkitFullscreenElement);
            var b = document.getElementById('sc-full');
            b.setAttribute('aria-pressed', on ? 'true' : 'false');
            b.title = on ? 'Exit full screen' : 'Full screen';
            b.setAttribute('aria-label', b.title);
        }
        document.addEventListener('fullscreenchange', onFullscreenChange);
        document.addEventListener('webkitfullscreenchange', onFullscreenChange);

        // ---- restart ----
        document.getElementById('sc-restart').addEventListener('click', function () { frame.src = frame.src; });

        // ---- mute (remembered in this browser) ----
        var muted = false;
        try { muted = localStorage.getItem('gh-muted') === '1'; } catch (e) {}
        var muteBtn = document.getElementById('sc-mute');
        function showMute() {
            muteBtn.setAttribute('aria-pressed', muted ? 'true' : 'false');
            muteBtn.title = muted ? 'Unmute' : 'Mute';
            muteBtn.setAttribute('aria-label', muted ? 'Unmute sound' : 'Mute sound');
        }
        showMute();
        muteBtn.addEventListener('click', function () {
            muted = !muted;
            try { localStorage.setItem('gh-muted', muted ? '1' : '0'); } catch (e) {}
            showMute();
            send(muted ? 'MUTE' : 'UNMUTE');
        });

        // ---- messages from the game (GameBridge) ----
        window.addEventListener('message', function (e) {
            if (e.source !== frame.contentWindow) return;
            var d = e.data || {};
            if (d.source !== 'gamehub' || d.slug !== slug) return;
            if (d.type === 'GAME_READY') {
                send('INIT', { platform: 'arcade' });
                if (muted) send('MUTE');                  // also after Restart
                ghSessions.start();                       // a new match
            }
            if (d.type === 'GAME_OVER') {
                ghSessions.end(d.score);                  // credits for this match
                setTimeout(ghSessions.start, 400);        // "play again" inside the game is the next match
                document.getElementById('score-value').textContent = Number(d.score || 0).toLocaleString();
                var box = document.getElementById('score');
                box.classList.remove('show'); void box.offsetWidth; box.classList.add('show');
            }
            if (d.type === 'EXIT' && (document.fullscreenElement || document.webkitFullscreenElement)) toggleFullscreen();
        });
        document.addEventListener('visibilitychange', function () { send(document.hidden ? 'PAUSE' : 'RESUME'); });

        // ---- like (header button + heart in the game box stay in sync) ----
        var likeBtn = document.getElementById('btn-like');
        var heartBtn = document.getElementById('sc-like');
        var busy = false;
        function showLike(liked, likes) {
            [likeBtn, heartBtn].forEach(function (b) { b.setAttribute('aria-pressed', liked ? 'true' : 'false'); });
            document.getElementById('like-label').textContent = liked ? 'Liked' : 'Like';
            heartBtn.title = liked ? 'Liked' : 'Like';
            if (likes !== undefined) {
                document.getElementById('like-count').textContent = Intl.NumberFormat('en', { notation: 'compact' }).format(likes);
            }
            if (liked) {
                [likeBtn, heartBtn].forEach(function (b) { b.classList.remove('pop'); void b.offsetWidth; b.classList.add('pop'); });
            }
        }
        function toggleLike() {
            if (busy) return;
            busy = true;
            fetch(likeBtn.dataset.url, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                credentials: 'same-origin'
            })
            .then(function (r) { return r.json(); })
            .then(function (res) { if (res.success) showLike(res.liked, res.likes); })
            .catch(function () {})
            .finally(function () { busy = false; });
        }
        likeBtn.addEventListener('click', toggleLike);
        heartBtn.addEventListener('click', toggleLike);
    })();
</script>
@endpush
