{{-- Slim banner for one game (the newest one). Needs: $game --}}
<a class="strip" href="{{ route('arcade.game', $game->slug) }}">
    @include('arcade._art', ['game' => $game])
    <span class="strip-text">
        <span class="strip-label">Just added</span>
        <b>{{ $game->name }}</b>
        @if ($game->description)<span class="strip-desc">{{ Str::limit($game->description, 90) }}</span>@endif
    </span>
    <span class="strip-play">@include('partials.icon', ['name' => 'play', 'size' => 13]) Play</span>
</a>
