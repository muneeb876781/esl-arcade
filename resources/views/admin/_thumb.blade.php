{{-- Needs: $game. Optional: $lg --}}
@if ($game->thumbnail_url)
    <img class="thumb {{ !empty($lg) ? 'lg' : '' }}" src="{{ $game->thumbnail_url }}" alt="" loading="lazy">
@else
    <span class="thumb hue-{{ $game->id % 5 }} {{ !empty($lg) ? 'lg' : '' }}" aria-hidden="true">{{ Str::upper(Str::substr($game->name, 0, 1)) }}</span>
@endif
