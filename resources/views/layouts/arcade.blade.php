@php
    // an app's own arcade (ESL Arcade...) or TNZ Play
    $siteName = $arcadeApp ? $arcadeApp->arcadeTitle() : config('gamehub.brand_title');
    $me = auth('player')->user();
    $fromApp = session('from_app');
    $economy = app(\App\Services\EconomyService::class);
    $balance = $me ? $economy->balance($me, (int) $arcadeApp?->id) : 0;
    // guests: what they've earned today (kept once they sign in), and the app's guest rule
    $guestEarned = $me ? 0 : $economy->guestPreview(request()->cookie('gh_vid'), (int) $arcadeApp?->id);
    $guestGate = !$me && $arcadeApp && $arcadeApp->guest_mode === 'gate';
    // "Back to ESL / ZVL": the player's own link back (sent in the handoff), else the app link from API keys; none = no button
    $backUrl = $arcadeApp ? ($me ? $me->returnUrlFor($arcadeApp) : $arcadeApp->app_url) : null;
    // EngageTrax: this arcade's website key, and who the player is
    $etx = app(\App\Services\EngageTraxService::class);
    $etxKey = $etx->keys($arcadeApp)['web'];
    $etxUser = $etxKey ? $etx->browserUser($me, $arcadeApp) : null;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $arcadeApp?->theme_bg ?: '#f3f4f6' }}">
    <title>@yield('title', $siteName) – {{ $siteName }}</title>
    <meta name="description" content="@yield('description', 'Free games you can play right in your browser.')">
    @if ($arcadeApp && $arcadeApp->arcade_logo)
        <link rel="icon" href="{{ $arcadeApp->arcadeLogoUrl() }}">
    @elseif (!$arcadeApp)
        @include('partials.favicon')
    @endif
    @unless ($arcadeApp)
        @include('partials.theme-head')
    @endunless
    <link rel="stylesheet" href="{{ asset('css/arcade.css') }}?v={{ @filemtime(public_path('css/arcade.css')) }}">
    @if ($arcadeApp)
        @include('partials.app-skin', ['app' => $arcadeApp])
    @endif
    @if ($etxKey)
        <script src="{{ config('gamehub.engagetrax_script') }}" data-key="{{ $etxKey }}"></script>
    @endif
    <script>
        // EngageTrax: ghTrack('game_started', {...}) sends "arcade_game_started". Safe to call even when EngageTrax isn't set up
        window.ghTrack = function (name, details) {
            try { if (window.engagetrax) window.engagetrax.track(@json(\App\Services\EngageTraxService::PREFIX) + name, details || {}); } catch (e) {}
        };
        (function () {
            if (!window.engagetrax) return;
            var user = @json($etxUser), was = null;
            try { was = localStorage.getItem('gh-etx-id'); } catch (e) {}
            try {
                // signed out (or someone else signed in) since the last page: start a new visitor
                if (was && (!user || user.identifier !== was)) window.engagetrax.reset();
                if (user) window.engagetrax.identify(user.identifier, user.info);
                localStorage[user ? 'setItem' : 'removeItem']('gh-etx-id', user ? user.identifier : '');
            } catch (e) {}
        })();
        // any "Sign in" link
        document.addEventListener('click', function (e) {
            var a = e.target.closest && e.target.closest('a[href]');
            if (a && a.origin === location.origin && a.pathname === @json(parse_url(route('player.login'), PHP_URL_PATH))) {
                ghTrack('signin_clicked', { from: location.pathname });
            }
        }, true);
    </script>
    @stack('head')
    @if ($me && $arcadeApp && $arcadeApp->session_only)
        <script>
            // session-only app: signed in for this tab only. A tab opened later (or after closing
            // the tab / browser) has no mark in sessionStorage, so it signs out.
            (function () {
                var key = 'gh-signed-in-tab';
                var freshSignIn = {{ session('signed_in_now') ? 'true' : 'false' }};
                try {
                    if (sessionStorage.getItem(key) || freshSignIn) {
                        sessionStorage.setItem(key, '1');
                        return;
                    }
                } catch (e) { return; }   // storage blocked: don't sign people out by mistake

                // tried a moment ago and still signed in? stop, never loop
                if (Date.now() - (+sessionStorage.getItem('gh-signout-at') || 0) < 15000) return;
                sessionStorage.setItem('gh-signout-at', Date.now());

                document.documentElement.style.visibility = 'hidden';
                var show = function () { document.documentElement.style.visibility = ''; };
                fetch(@json(route('player.logout')), {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'text/html' }
                }).then(function (r) { r.ok ? location.reload() : show(); }, show);
            })();
        </script>
    @endif
</head>
<body class="{{ $arcadeApp ? 'app-arcade' : '' }}">
    <header class="topbar {{ !empty($search) ? 'searching' : '' }}" id="topbar">
        <div class="topbar-main">
        <div class="wrap bar">
            <a class="logo" href="{{ route('home') }}" aria-label="{{ $siteName }} home">
                @if (!$arcadeApp)
                    @include('partials.logo', ['height' => 26])
                @elseif ($arcadeApp->arcade_logo)
                    {{-- if the logo file is missing, the name shows instead --}}
                    <img class="app-logo" src="{{ $arcadeApp->arcadeLogoUrl() }}" alt="{{ $siteName }}"
                         onerror="this.style.display = 'none'; this.nextElementSibling.hidden = false;">
                    <span class="app-logo-text" hidden>{{ $siteName }}</span>
                @else
                    <span class="app-logo-text">{{ $siteName }}</span>
                @endif
            </a>

            <div class="top-tools">
                <form class="search" action="{{ route('home') }}" method="GET" role="search" id="search-form"
                      data-suggest="{{ route('arcade.suggest') }}">
                    @include('partials.icon', ['name' => 'search', 'size' => 18])
                    <label for="game-search" class="sr-only">Search games</label>
                    <input type="search" id="game-search" name="q" value="{{ $search ?? '' }}" placeholder="Search for games"
                           autocomplete="off" role="combobox" aria-expanded="false" aria-controls="suggest-list" aria-autocomplete="list">
                    <button type="button" class="search-close" id="search-close" aria-label="Close search">@include('partials.icon', ['name' => 'close', 'size' => 18])</button>
                    <div class="suggest" id="suggest-list" role="listbox" hidden></div>
                </form>
                <button type="button" class="icon-btn search-open" id="search-open" aria-label="Search games">@include('partials.icon', ['name' => 'search', 'size' => 20])</button>
                @if ($backUrl)
                    <a class="back-app" href="{{ $backUrl }}" aria-label="Back to {{ $arcadeApp->name }}">
                        @include('partials.icon', ['name' => 'back', 'size' => 18])
                        <span>Back to {{ $arcadeApp->name }}</span>
                    </a>
                @endif
                @unless ($arcadeApp)
                    @include('partials.theme-toggle')
                @endunless

                @if ($me)
                    <a class="wallet-chip" href="{{ route('account') }}" title="Your wallet" aria-label="Your wallet: {{ number_format($balance) }} credits">
                        @include('partials.icon', ['name' => 'coin', 'size' => 18])
                        <b id="wallet-balance">{{ \App\Models\Game::shortNumber($balance) }}</b>
                    </a>
                @else
                    <a class="wallet-chip guest-chip" href="{{ route('player.login') }}" title="Credits you earned. Sign in to keep them" aria-label="{{ number_format($guestEarned) }} credits earned. Sign in to keep them">
                        @include('partials.icon', ['name' => 'coin', 'size' => 18])
                        <b id="wallet-balance">{{ \App\Models\Game::shortNumber($guestEarned) }}</b>
                        <small>Sign in to keep</small>
                    </a>
                    <a class="btn btn-primary signin-btn" href="{{ route('player.login') }}">Sign in</a>
                @endif
            </div>
        </div>
        </div>

        {{-- category tiles: a sideways-scrolling row under the bar --}}
        @if (!empty($categories) && $categories->count())
            <nav class="catbar" aria-label="Categories">
                <div class="wrap">
                    <a href="{{ route('home') }}" class="{{ request()->routeIs('home') && empty($category) && empty($search) ? 'on' : '' }}">
                        <span class="cat-icon cat-home" aria-hidden="true">@include('partials.icon', ['name' => 'home', 'size' => 13])</span>For you
                    </a>
                    @foreach ($categories as $cat => $icon)
                        <a href="{{ route('home', ['category' => $cat]) }}" class="{{ ($category ?? null) === $cat ? 'on' : '' }}">
                            <span class="cat-icon" aria-hidden="true">
                                @if ($icon)<img src="{{ $icon }}" alt="" loading="lazy">@else{{ Str::upper(Str::substr($cat, 0, 1)) }}@endif
                            </span>{{ Str::title($cat) }}
                        </a>
                    @endforeach
                </div>
            </nav>
        @endif
    </header>

    @if (session('ok') || session('error'))
        <div class="wrap flash-wrap">
            <div class="flash {{ session('error') ? 'flash-error' : '' }}" role="status">{{ session('ok') ?: session('error') }}</div>
        </div>
    @endif

    <main>
        @yield('content')
    </main>

    @unless ($arcadeApp)
        <footer class="foot">
            <div class="wrap">Play free in your browser. No download needed. Sign in to keep the credits you earn.</div>
        </footer>
    @endunless


    <script>
        // search: open/close on phones, game suggestions while typing (typos are fine)
        (function () {
            var bar = document.getElementById('topbar');
            var form = document.getElementById('search-form');
            var input = document.getElementById('game-search');
            var list = document.getElementById('suggest-list');
            if (!form || !input) return;
            var timer = null, items = [], active = -1, lastQ = '';

            document.getElementById('search-open').addEventListener('click', function () {
                bar.classList.add('searching');
                input.focus();
            });
            document.getElementById('search-close').addEventListener('click', function () {
                bar.classList.remove('searching');
                input.value = '';
                hide();
            });

            function hide() { list.hidden = true; input.setAttribute('aria-expanded', 'false'); active = -1; }
            function esc(t) { var d = document.createElement('div'); d.textContent = t == null ? '' : t; return d.innerHTML; }

            function render(games, q) {
                items = games;
                active = -1;
                if (!games.length) {
                    list.innerHTML = '<div class="suggest-empty">No games match “' + esc(q) + '”</div>';
                } else {
                    list.innerHTML = games.map(function (g, i) {
                        var icon = g.icon ? '<img src="' + esc(g.icon) + '" alt="">' : '<span class="fallback hue-' + (i % 5) + '">' + esc(g.name.charAt(0)) + '</span>';
                        return '<a class="suggest-row" role="option" id="sg-' + i + '" href="' + esc(g.url) + '">' +
                            '<span class="suggest-icon">' + icon + '</span>' +
                            '<span class="suggest-text"><b>' + esc(g.name) + '</b><small>' + esc(g.category || '') + '</small></span></a>';
                    }).join('') + '<button type="submit" class="suggest-all">See all results for “' + esc(q) + '”</button>';
                }
                list.hidden = false;
                input.setAttribute('aria-expanded', 'true');
            }

            function mark(n) {
                var rows = list.querySelectorAll('.suggest-row');
                if (!rows.length) return;
                active = (n + rows.length) % rows.length;
                rows.forEach(function (r, i) { r.classList.toggle('on', i === active); });
                input.setAttribute('aria-activedescendant', 'sg-' + active);
            }

            input.addEventListener('input', function () {
                var q = input.value.trim();
                clearTimeout(timer);
                if (q.length < 2) { hide(); return; }
                timer = setTimeout(function () {
                    lastQ = q;
                    fetch(form.dataset.suggest + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } })
                        .then(function (r) { return r.json(); })
                        .then(function (data) { if (q === lastQ && input.value.trim() === q) render(data.games || [], q); })
                        .catch(hide);
                }, 180);
            });

            input.addEventListener('keydown', function (e) {
                if (list.hidden) return;
                if (e.key === 'ArrowDown') { e.preventDefault(); mark(active + 1); }
                else if (e.key === 'ArrowUp') { e.preventDefault(); mark(active - 1); }
                else if (e.key === 'Escape') { hide(); }
                else if (e.key === 'Enter' && active >= 0) { e.preventDefault(); location.href = items[active].url; }
            });

            document.addEventListener('click', function (e) { if (!form.contains(e.target)) hide(); });
        })();
    </script>
    @if ($guestGate)
        <script>
            // "sign up first" arcade: opening any game sends a guest to sign-up
            document.addEventListener('click', function (e) {
                var a = e.target.closest && e.target.closest('a[href]');
                if (!a || a.origin !== location.origin || a.pathname.indexOf('/game/') !== 0) return;
                e.preventDefault();
                location.href = @json(route('player.login')) + '?next=' + encodeURIComponent(a.pathname + a.search);
            });
        </script>
    @endif
    @stack('scripts')
</body>
</html>
