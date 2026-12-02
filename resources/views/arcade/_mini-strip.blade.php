{{-- Compact row of small icons. Needs: $title, $list, $link --}}
<section class="mini-strip" aria-label="{{ $title }}">
    <div class="section-head">
        <h2>{{ $title }}</h2>
        <a class="see-all" href="{{ $link }}">See all @include('partials.icon', ['name' => 'next', 'size' => 16])</a>
    </div>
    <div class="mini-row">
        @foreach ($list as $game)
            <a class="mini" href="{{ route('arcade.game', $game->slug) }}">
                <span class="mini-icon">
                    @if ($game->thumbnail_url)<img src="{{ $game->thumbnail_url }}" alt="" loading="lazy">@else<span class="fallback hue-{{ $game->id % 5 }}" aria-hidden="true">{{ Str::upper(Str::substr($game->name, 0, 1)) }}</span>@endif
                </span>
                <b>{{ $game->name }}</b>
            </a>
        @endforeach
    </div>
</section>
