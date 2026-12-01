@extends('layouts.arcade')

@section('title', $game->name)
@section('description', $game->description ? Str::limit($game->description, 150) : 'Play ' . $game->name . ' free in your browser.')

@section('content')
<div class="wrap game-page">

    <a class="crumb" href="{{ route('home') }}">@include('partials.icon', ['name' => 'back', 'size' => 16]) All games</a>

    <header class="app-head">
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
            <div class="stats-row">
                <div><b>{{ \App\Models\Game::shortNumber($game->plays_count) }}</b><span>Plays</span></div>
                <div><b id="like-count">{{ \App\Models\Game::shortNumber($game->likes_count) }}</b><span>Likes</span></div>
                <div><b>{{ $game->orientation === 'landscape' ? 'Landscape' : 'Portrait' }}</b><span>Screen</span></div>
                @if ($live && $live->engine === 'unity')
                    <div><b>Unity</b><span>Made with</span></div>
                @endif
            </div>
        </div>

        <div class="app-actions">
            <button class="btn btn-primary" type="button" id="btn-fullscreen">@include('partials.icon', ['name' => 'expand', 'size' => 16]) Play full screen</button>
            <button class="btn btn-like" type="button" id="btn-like"
                    aria-pressed="{{ $liked ? 'true' : 'false' }}"
                    data-url="{{ route('arcade.like', $game->slug) }}">
                @include('partials.icon', ['name' => 'heart', 'size' => 16])
                <span id="like-label">{{ $liked ? 'Liked' : 'Like' }}</span>
            </button>
        </div>
    </header>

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
            </div>

            <div class="toolbar">
                <button class="btn btn-quiet" type="button" id="btn-restart">@include('partials.icon', ['name' => 'reload', 'size' => 15]) Restart</button>
            </div>
        </section>

        <aside class="details">
            <h2>About this game</h2>
            <p class="desc">{{ $game->description ?: 'No description yet.' }}</p>

            <dl class="facts">
                <dt>Plays</dt>
                <dd>{{ number_format($game->plays_count) }}</dd>
                <dt>Likes</dt>
                <dd>{{ number_format($game->likes_count) }}</dd>
                @if ($live)
                    <dt>Updated</dt>
                    <dd>{{ $live->created_at?->format('j M Y') }}</dd>
                @endif
            </dl>

            <div class="score" id="score" role="status" aria-live="polite">
                <span>Your last score</span>
                <b id="score-value">0</b>
            </div>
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
<script>
    (function () {
        var frame = document.getElementById('game-frame');
        var stage = document.getElementById('stage');
        var slug = @json($game->slug);

        document.getElementById('btn-fullscreen').addEventListener('click', function () {
            if (document.fullscreenElement) { document.exitFullscreen(); return; }
            (stage.requestFullscreen || stage.webkitRequestFullscreen || function () {}).call(stage);
        });
        document.getElementById('btn-restart').addEventListener('click', function () { frame.src = frame.src; });

        // talk to the game (GameBridge)
        function send(type, data) {
            frame.contentWindow && frame.contentWindow.postMessage(data ? { type: type, data: data } : { type: type }, '*');
        }
        window.addEventListener('message', function (e) {
            if (e.source !== frame.contentWindow) return;
            var d = e.data || {};
            if (d.source !== 'gamehub' || d.slug !== slug) return;
            if (d.type === 'GAME_READY') send('INIT', { platform: 'arcade' });
            if (d.type === 'GAME_OVER') {
                document.getElementById('score-value').textContent = Number(d.score || 0).toLocaleString();
                var box = document.getElementById('score');
                box.classList.remove('show'); void box.offsetWidth; box.classList.add('show');
            }
        });
        document.addEventListener('visibilitychange', function () { send(document.hidden ? 'PAUSE' : 'RESUME'); });

        // like / unlike
        var btn = document.getElementById('btn-like');
        var busy = false;
        btn.addEventListener('click', function () {
            if (busy) return;
            busy = true;
            fetch(btn.dataset.url, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                credentials: 'same-origin'
            })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res.success) return;
                btn.setAttribute('aria-pressed', res.liked ? 'true' : 'false');
                document.getElementById('like-label').textContent = res.liked ? 'Liked' : 'Like';
                document.getElementById('like-count').textContent = Intl.NumberFormat('en', { notation: 'compact' }).format(res.likes);
                if (res.liked) { btn.classList.remove('pop'); void btn.offsetWidth; btn.classList.add('pop'); }
            })
            .catch(function () {})
            .finally(function () { busy = false; });
        });
    })();
</script>
@endpush
