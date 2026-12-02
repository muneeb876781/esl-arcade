{{-- Icon + name + category + plays, for list rows. Needs: $game --}}
<span class="trend-icon">
    @if ($game->thumbnail_url)
        <img src="{{ $game->thumbnail_url }}" alt="" loading="lazy" decoding="async">
    @else
        <span class="fallback hue-{{ $game->id % 5 }}" aria-hidden="true">{{ Str::upper(Str::substr($game->name, 0, 1)) }}</span>
    @endif
</span>
<span class="trend-text">
    <b>{{ $game->name }}</b>
    <span class="meta">
        @if ($game->category)<span>{{ Str::title($game->category) }}</span>@endif
        @include('arcade._plays', ['n' => $game->plays_count])
    </span>
</span>
