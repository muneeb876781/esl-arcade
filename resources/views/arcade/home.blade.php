@extends('layouts.arcade')

@section('title', $category ? Str::title($category) . ' games' : 'Play free games')

@section('content')
<div class="wrap">

    @if ($featured && !$category && $search === '')
        <section class="hero" aria-label="Featured games">
            <div class="hero-main">
            {{-- left: collage of games, the featured one big --}}
            <div class="collage">
                @foreach ($collage as $g)
                    <a class="tile {{ $loop->first ? 'big' : '' }}" href="{{ route('arcade.game', $g->slug) }}"
                       title="{{ $g->name }}" aria-label="{{ $g->name }}">
                        @if ($g->thumbnail_url)
                            <img src="{{ $g->thumbnail_url }}" alt="" loading="{{ $loop->index < 5 ? 'eager' : 'lazy' }}" decoding="async">
                        @else
                            <span class="fallback hue-{{ $g->id % 5 }}" aria-hidden="true">{{ Str::upper(Str::substr($g->name, 0, 1)) }}</span>
                        @endif
                        @if ($loop->first)
                            <span class="tile-tag">{{ $featured->is_featured ? 'Featured' : 'Most played' }}</span>
                        @endif
                    </a>
                @endforeach
            </div>

            {{-- featured games banner: fills the space under the collage, rotates every few seconds --}}
            @if ($spotlight->count())
                <div class="spotlight" id="spotlight" aria-roledescription="carousel" aria-label="Featured games">
                    @foreach ($spotlight as $s)
                        <a class="spot {{ $loop->first ? 'on' : '' }}" href="{{ route('arcade.game', $s->slug) }}"
                           aria-label="Play {{ $s->name }}" {{ $loop->first ? '' : 'tabindex=-1 aria-hidden=true' }}>
                            @if ($s->banner_url)
                                <img class="spot-bg" src="{{ $s->banner_url }}" alt="" loading="{{ $loop->first ? 'eager' : 'lazy' }}">
                            @elseif ($s->thumbnail_url)
                                <img class="spot-bg blur" src="{{ $s->thumbnail_url }}" alt="" loading="{{ $loop->first ? 'eager' : 'lazy' }}">
                                <img class="spot-art" src="{{ $s->thumbnail_url }}" alt="" loading="{{ $loop->first ? 'eager' : 'lazy' }}">
                            @else
                                <span class="spot-bg fallback hue-{{ $s->id % 5 }}" aria-hidden="true"></span>
                            @endif
                            <span class="spot-text">
                                <span class="spot-label">{{ $s->is_featured ? 'Featured' : 'Popular' }}</span>
                                <b class="spot-name">{{ $s->name }}</b>
                                <span class="spot-meta">
                                    @if ($s->category){{ Str::title($s->category) }} &nbsp;·&nbsp; @endif{{ \App\Models\Game::shortNumber($s->plays_count) }} plays
                                </span>
                                <span class="spot-play">@include('partials.icon', ['name' => 'play', 'size' => 14]) Play</span>
                            </span>
                        </a>
                    @endforeach

                    @if ($spotlight->count() > 1)
                        <div class="spot-dots" role="tablist" aria-label="Choose featured game">
                            @foreach ($spotlight as $s)
                                <button type="button" class="{{ $loop->first ? 'on' : '' }}" aria-label="{{ $s->name }}" data-i="{{ $loop->index }}"></button>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif
            </div>

            {{-- right: featured game + trending --}}
            <div class="hero-info">
                <span class="hero-label">{{ $featured->is_featured ? 'Featured game' : 'Most played this week' }}</span>
                <h1 class="hero-title">{{ $featured->name }}</h1>
                <div class="meta hero-meta">
                    @if ($featured->category)<span>{{ Str::title($featured->category) }}</span>@endif
                    <span>{{ \App\Models\Game::shortNumber($featured->plays_count) }} plays</span>
                    <span>@include('partials.icon', ['name' => 'heart', 'size' => 13]) {{ \App\Models\Game::shortNumber($featured->likes_count) }}</span>
                </div>
                @if ($featured->description)
                    <p class="hero-desc">{{ Str::limit($featured->description, 160) }}</p>
                @endif
                <div class="hero-actions">
                    <a class="btn btn-primary btn-lg" href="{{ route('arcade.game', $featured->slug) }}">@include('partials.icon', ['name' => 'play', 'size' => 15]) Play now</a>
                </div>

                @if ($trending->count())
                    <div class="trending">
                        <h2>Trending now</h2>
                        @foreach ($trending as $t)
                            <a class="trend-row" href="{{ route('arcade.game', $t->slug) }}">
                                <span class="trend-icon">
                                    @if ($t->thumbnail_url)
                                        <img src="{{ $t->thumbnail_url }}" alt="" loading="lazy">
                                    @else
                                        <span class="fallback hue-{{ $t->id % 5 }}" aria-hidden="true">{{ Str::upper(Str::substr($t->name, 0, 1)) }}</span>
                                    @endif
                                </span>
                                <span class="trend-text">
                                    <b>{{ $t->name }}</b>
                                    <span class="meta">
                                        @if ($t->category)<span>{{ Str::title($t->category) }}</span>@endif
                                        <span>{{ \App\Models\Game::shortNumber($t->plays_count) }} plays</span>
                                    </span>
                                </span>
                                <span class="trend-go" aria-hidden="true">@include('partials.icon', ['name' => 'play', 'size' => 12])</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif

    <section aria-label="Games">
        <div class="section-head">
            <h2>
                @if ($search !== '')
                    Results for “{{ $search }}”
                @elseif ($category)
                    {{ Str::title($category) }} games
                @else
                    All games
                @endif
            </h2>

            <nav class="chips" aria-label="Sort games">
                @foreach (['popular' => 'Popular', 'new' => 'New', 'liked' => 'Most liked'] as $key => $label)
                    <a class="chip {{ $sort === $key ? 'on' : '' }}"
                       href="{{ route('home', array_filter(['category' => $category, 'q' => $search ?: null, 'sort' => $key])) }}">{{ $label }}</a>
                @endforeach
            </nav>
        </div>

        @if ($games->isEmpty())
            <div class="empty">
                @if ($search !== '')
                    <strong>No games match “{{ $search }}”</strong>
                    Try a shorter name, or <a href="{{ route('home') }}">see all games</a>.
                @else
                    <strong>No games here yet</strong>
                    New games appear as soon as they're published.
                @endif
            </div>
        @else
            <div class="grid" id="game-grid">
                @foreach ($games as $game)
                    @include('arcade._card', ['game' => $game])
                @endforeach
            </div>
            <div class="empty" id="no-results" hidden>
                <strong>No games match “<span id="no-results-q"></span>”</strong>
                Try a shorter name.
            </div>
        @endif
    </section>
</div>
@endsection

@push('scripts')
<script>
    // featured banner: rotate every 6s, pause on hover/focus, dots to jump
    (function () {
        var box = document.getElementById('spotlight');
        if (!box) return;
        var slides = box.querySelectorAll('.spot');
        var dots = box.querySelectorAll('.spot-dots button');
        if (slides.length < 2) return;
        var i = 0, timer = null;
        var still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        function show(n) {
            slides[i].classList.remove('on'); dots[i].classList.remove('on');
            slides[i].setAttribute('tabindex', '-1'); slides[i].setAttribute('aria-hidden', 'true');
            i = (n + slides.length) % slides.length;
            slides[i].classList.add('on'); dots[i].classList.add('on');
            slides[i].removeAttribute('tabindex'); slides[i].removeAttribute('aria-hidden');
        }
        function start() { if (!still) { stop(); timer = setInterval(function () { show(i + 1); }, 6000); } }
        function stop() { clearInterval(timer); }

        dots.forEach(function (d) { d.addEventListener('click', function () { show(+d.dataset.i); start(); }); });
        box.addEventListener('mouseenter', stop);
        box.addEventListener('mouseleave', start);
        box.addEventListener('focusin', stop);
        box.addEventListener('focusout', start);
        start();
    })();

    // instant filter while typing (Enter still searches on the server)
    (function () {
        var input = document.getElementById('game-search');
        var grid = document.getElementById('game-grid');
        if (!input || !grid) return;
        var cards = grid.querySelectorAll('.card');
        var empty = document.getElementById('no-results');

        input.addEventListener('input', function () {
            var q = input.value.trim().toLowerCase();
            var shown = 0;
            cards.forEach(function (c) {
                var match = !q || c.dataset.name.indexOf(q) !== -1;
                c.hidden = !match;
                if (match) shown++;
            });
            empty.hidden = shown !== 0;
            document.getElementById('no-results-q').textContent = input.value.trim();
        });
    })();
</script>
@endpush
