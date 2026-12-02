<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f3f4f6">
    <title>@yield('title', config('gamehub.brand_title')) – {{ config('gamehub.brand_title') }}</title>
    <meta name="description" content="@yield('description', 'Free games you can play right in your browser.')">
    @include('partials.favicon')
    @include('partials.theme-head')
    <link rel="stylesheet" href="{{ asset('css/arcade.css') }}?v={{ @filemtime(public_path('css/arcade.css')) }}">
    @stack('head')
</head>
<body>
    <header class="topbar {{ !empty($search) ? 'searching' : '' }}" id="topbar">
        <div class="wrap bar">
            <a class="logo" href="{{ route('home') }}" aria-label="{{ config('gamehub.brand_title') }} home">{{ config('gamehub.brand') }}</a>

            @if (!empty($categories) && $categories->count())
                <nav class="topnav" aria-label="Categories">
                    <a href="{{ route('home') }}" class="{{ request()->routeIs('home') && empty($category) && empty($search) ? 'on' : '' }}">For you</a>
                    @foreach ($categories as $cat)
                        <a href="{{ route('home', ['category' => $cat]) }}" class="{{ ($category ?? null) === $cat ? 'on' : '' }}">{{ Str::title($cat) }}</a>
                    @endforeach
                </nav>
            @endif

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
                @include('partials.theme-toggle')
            </div>
        </div>

        {{-- phones: categories as a sideways row under the bar --}}
        @if (!empty($categories) && $categories->count())
            <nav class="catbar" aria-label="Categories">
                <div class="wrap">
                    <a href="{{ route('home') }}" class="{{ request()->routeIs('home') && empty($category) && empty($search) ? 'on' : '' }}">For you</a>
                    @foreach ($categories as $cat)
                        <a href="{{ route('home', ['category' => $cat]) }}" class="{{ ($category ?? null) === $cat ? 'on' : '' }}">{{ Str::title($cat) }}</a>
                    @endforeach
                </div>
            </nav>
        @endif
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="foot">
        <div class="wrap">Play free in your browser. No download, no sign-up.</div>
    </footer>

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
    @stack('scripts')
</body>
</html>
