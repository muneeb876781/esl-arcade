{{-- Wide picture for a game: its banner, else its icon on a blurred copy of itself. Needs: $game --}}
<span class="art">
    @if ($game->banner_url)
        <img class="art-bg" src="{{ $game->banner_url }}" alt="" loading="lazy">
    @elseif ($game->thumbnail_url)
        <img class="art-bg blur" src="{{ $game->thumbnail_url }}" alt="" loading="lazy">
        <img class="art-icon" src="{{ $game->thumbnail_url }}" alt="" loading="lazy">
    @else
        <span class="art-bg fallback hue-{{ $game->id % 5 }}" aria-hidden="true">{{ Str::upper(Str::substr($game->name, 0, 1)) }}</span>
    @endif
</span>
