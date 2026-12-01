{{-- One game tile. Needs: $game --}}
@php $isNew = $game->created_at && $game->created_at->gt(now()->subDays(14)); @endphp
<a class="card" href="{{ route('arcade.game', $game->slug) }}" data-name="{{ Str::lower($game->name . ' ' . $game->category) }}">
    <div class="card-art">
        @if ($game->thumbnail_url)
            <img src="{{ $game->thumbnail_url }}" alt="" loading="lazy" decoding="async">
        @else
            <span class="fallback hue-{{ $game->id % 5 }}" aria-hidden="true">{{ Str::upper(Str::substr($game->name, 0, 1)) }}</span>
        @endif
        @if ($isNew)
            <span class="card-tag">New</span>
        @endif
    </div>
    <h3 class="card-name">{{ $game->name }}</h3>
    <div class="meta">
        @if ($game->category)<span>{{ Str::title($game->category) }}</span>@endif
        <span title="{{ number_format($game->plays_count) }} plays">{{ \App\Models\Game::shortNumber($game->plays_count) }} plays</span>
    </div>
</a>
