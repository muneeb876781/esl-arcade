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
                                    @if ($s->category)<span>{{ Str::title($s->category) }}</span>@endif
                                    @include('arcade._plays', ['n' => $s->plays_count])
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

            {{-- right: featured game + trending, one panel the same height as the left --}}
            <div class="hero-info">
                <span class="hero-label">{{ $featured->is_featured ? 'Featured game' : 'Most played this week' }}</span>
                <div class="hi-head">
                    <span class="hi-icon">
                        @if ($featured->thumbnail_url)
                            <img src="{{ $featured->thumbnail_url }}" alt="">
                        @else
                            <span class="fallback hue-{{ $featured->id % 5 }}" aria-hidden="true">{{ Str::upper(Str::substr($featured->name, 0, 1)) }}</span>
                        @endif
                    </span>
                    <span class="hi-title">
                        <h1 class="hero-title">{{ $featured->name }}</h1>
                        <span class="meta hero-meta">
                            @if ($featured->category)<span>{{ Str::title($featured->category) }}</span>@endif
                            @include('arcade._plays', ['n' => $featured->plays_count])
                            <span>@include('partials.icon', ['name' => 'heart', 'size' => 12]) <span id="hero-likes">{{ \App\Models\Game::shortNumber($featured->likes_count) }}</span></span>
                        </span>
                    </span>
                </div>
                @if ($featured->description)
                    <p class="hero-desc">{{ Str::limit($featured->description, 150) }}</p>
                @endif
                <div class="hero-actions">
                    <a class="btn btn-primary btn-lg" href="{{ route('arcade.game', $featured->slug) }}">@include('partials.icon', ['name' => 'play', 'size' => 14]) Play now</a>
                    <button type="button" class="hero-like" id="hero-like" aria-label="Like {{ $featured->name }}"
                            aria-pressed="{{ $featuredLiked ? 'true' : 'false' }}" data-url="{{ route('arcade.like', $featured->slug) }}">
                        @include('partials.icon', ['name' => 'heart', 'size' => 16])
                    </button>
                </div>

                @if ($trending->count())
                    <div class="trending">
                        <div class="trending-head"><h2>Trending now</h2><a class="see-all" href="{{ route('home', ['sort' => 'popular']) }}#all">See all</a></div>
                        @foreach ($trending as $t)
                            <a class="trend-row" href="{{ route('arcade.game', $t->slug) }}">
                                <span class="rank">{{ $loop->iteration }}</span>
                                @include('arcade._row', ['game' => $t])
                                <span class="trend-play">Play</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- home only: a slider, one feature row per category, then compact strips --}}
    @if (!$category && $search === '')

        @if ($slider->count() >= 4)
            <section class="shelf slider" aria-label="Popular right now">
                <div class="section-head">
                    <h2>Popular right now</h2>
                    <div class="shelf-tools">
                        <a class="see-all" href="{{ route('home', ['sort' => 'popular']) }}#all">See all @include('partials.icon', ['name' => 'next', 'size' => 16])</a>
                        <button class="shelf-btn prev" type="button" aria-label="Scroll popular games left">@include('partials.icon', ['name' => 'back', 'size' => 18])</button>
                        <button class="shelf-btn next" type="button" aria-label="Scroll popular games right">@include('partials.icon', ['name' => 'next', 'size' => 18])</button>
                    </div>
                </div>
                <div class="shelf-row">
                    @foreach ($slider as $g)
                        <a class="slide" href="{{ route('arcade.game', $g->slug) }}">
                            @include('arcade._art', ['game' => $g])
                            <span class="slide-foot">
                                <span class="slide-text"><b>{{ $g->name }}</b>
                                    <span class="meta">@if ($g->category)<span>{{ Str::title($g->category) }}</span>@endif @include('arcade._plays', ['n' => $g->plays_count])</span>
                                </span>
                                <span class="trend-go" aria-hidden="true">@include('partials.icon', ['name' => 'play', 'size' => 12])</span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        @foreach ($rows as $cat => $row)
            @php $big = $row['big']; @endphp
            <section class="feature-row {{ $loop->even ? 'flip' : '' }}" aria-label="{{ Str::title($cat) }} games">
                <div class="section-head">
                    <h2>{{ Str::title($cat) }} games</h2>
                    <a class="see-all" href="{{ route('home', ['category' => $cat]) }}">See all {{ $row['count'] }} @include('partials.icon', ['name' => 'next', 'size' => 16])</a>
                </div>
                <div class="fr-grid">
                    <a class="fr-big" href="{{ route('arcade.game', $big->slug) }}">
                        @include('arcade._art', ['game' => $big])
                        <span class="fr-foot">
                            <span class="hi-icon small">
                                @if ($big->thumbnail_url)<img src="{{ $big->thumbnail_url }}" alt="">@else<span class="fallback hue-{{ $big->id % 5 }}" aria-hidden="true">{{ Str::upper(Str::substr($big->name, 0, 1)) }}</span>@endif
                            </span>
                            <span class="fr-text">
                                <span class="fr-label">{{ $big->is_featured ? 'Featured' : 'Top in ' . Str::lower($cat) }}</span>
                                <b>{{ $big->name }}</b>
                                <span class="meta">@include('arcade._plays', ['n' => $big->plays_count])</span>
                            </span>
                            <span class="btn btn-primary">Play</span>
                        </span>
                    </a>
                    @foreach ($row['games'] as $game)
                        @include('arcade._card', ['game' => $game])
                    @endforeach
                </div>
            </section>

            {{-- after the first row: the newest game as a slim banner --}}
            @if ($loop->first && $latest)
                @include('arcade._strip', ['game' => $latest])
            @endif
        @endforeach

        @if ($rows->isEmpty() && $latest)
            @include('arcade._strip', ['game' => $latest])
        @endif

        @if ($more->count() >= 3)
            @include('arcade._mini-strip', ['title' => 'More games', 'list' => $more, 'link' => route('home', ['sort' => 'popular']) . '#all'])
        @endif

        @if ($newest->count() >= 4)
            @include('arcade._mini-strip', ['title' => 'New games', 'list' => $newest, 'link' => route('home', ['sort' => 'new']) . '#all'])
        @endif
    @endif

    @if ($showAll)
    <section aria-label="Games" id="all">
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
                    Check the spelling or try one word, or <a href="{{ route('home') }}">see all games</a>.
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
        @endif
    </section>
    @endif
</div>
@endsection

@push('scripts')
<script>
    // like the featured game from the home page
    (function () {
        var btn = document.getElementById('hero-like');
        if (!btn) return;
        var token = document.querySelector('meta[name="csrf-token"]').content;
        btn.addEventListener('click', function () {
            btn.disabled = true;
            fetch(btn.dataset.url, { method: 'POST', headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (!d.success) return;
                    btn.setAttribute('aria-pressed', d.liked ? 'true' : 'false');
                    document.getElementById('hero-likes').textContent = d.likes;
                })
                .finally(function () { btn.disabled = false; });
        });
    })();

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


    // shelf arrows: scroll a row by most of its width; hide arrows a row doesn't need
    document.querySelectorAll('.shelf').forEach(function (shelf) {
        var row = shelf.querySelector('.shelf-row');
        var prev = shelf.querySelector('.shelf-btn.prev');
        var next = shelf.querySelector('.shelf-btn.next');
        if (!row || !prev || !next) return;
        function update() {
            var max = row.scrollWidth - row.clientWidth - 2;
            prev.disabled = row.scrollLeft <= 2;
            next.disabled = row.scrollLeft >= max;
            prev.parentNode.classList.toggle('no-scroll', max <= 0);
        }
        prev.addEventListener('click', function () { row.scrollBy({ left: -row.clientWidth * .85, behavior: 'smooth' }); });
        next.addEventListener('click', function () { row.scrollBy({ left: row.clientWidth * .85, behavior: 'smooth' }); });
        row.addEventListener('scroll', update, { passive: true });
        window.addEventListener('resize', update);
        update();
    });
</script>
@endpush
