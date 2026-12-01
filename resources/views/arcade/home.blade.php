@extends('layouts.arcade')

@section('title', $category ? Str::title($category) . ' games' : 'Play free games')

@section('content')
<div class="wrap">

    @if ($featured && !$category && $search === '')
        <section class="hero" aria-label="Featured game">
            <a class="hero-card" href="{{ route('arcade.game', $featured->slug) }}">
                @if ($featured->banner_url)
                    <div class="hero-media" style="background-image: url('{{ $featured->banner_url }}')"></div>
                @else
                    <div class="hero-media hero-fallback"></div>
                    <div class="hero-thumb">
                        @if ($featured->thumbnail_url)
                            <img src="{{ $featured->thumbnail_url }}" alt="" style="width: 100%; height: 100%; object-fit: cover;">
                        @else
                            <span class="fallback hue-{{ $featured->id % 5 }}" style="font-size: 110px;">{{ Str::upper(Str::substr($featured->name, 0, 1)) }}</span>
                        @endif
                    </div>
                @endif

                <div class="hero-body">
                    <span class="hero-label">{{ $featured->is_featured ? 'Featured' : 'Most played' }}</span>
                    <h1 class="hero-title">{{ $featured->name }}</h1>
                    @if ($featured->description)
                        <p class="hero-desc">{{ Str::limit($featured->description, 150) }}</p>
                    @endif
                    <div class="hero-actions">
                        <span class="btn btn-primary">@include('partials.icon', ['name' => 'play', 'size' => 14]) Play now</span>
                        <div class="meta">
                            <span>{{ \App\Models\Game::shortNumber($featured->plays_count) }} plays</span>
                            <span>@include('partials.icon', ['name' => 'heart', 'size' => 13]) {{ \App\Models\Game::shortNumber($featured->likes_count) }}</span>
                        </div>
                    </div>
                </div>
            </a>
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
