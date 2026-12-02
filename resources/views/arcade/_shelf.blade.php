{{-- One sideways-scrolling row of games. Needs: $title, $list, $style ('cards' or 'list'), $more (url) --}}
<section class="shelf shelf-{{ $style }}" aria-label="{{ $title }}">
    <div class="section-head">
        <h2>{{ $title }}</h2>
        <div class="shelf-tools">
            <a class="see-all" href="{{ $more }}">See all @include('partials.icon', ['name' => 'next', 'size' => 16])</a>
            <button class="shelf-btn prev" type="button" aria-label="Scroll {{ $title }} left">@include('partials.icon', ['name' => 'back', 'size' => 18])</button>
            <button class="shelf-btn next" type="button" aria-label="Scroll {{ $title }} right">@include('partials.icon', ['name' => 'next', 'size' => 18])</button>
        </div>
    </div>

    <div class="shelf-row">
        @foreach ($list as $game)
            @if ($style === 'list')
                <a class="list-item" href="{{ route('arcade.game', $game->slug) }}">
                    @include('arcade._row', ['game' => $game])
                    <span class="trend-go" aria-hidden="true">@include('partials.icon', ['name' => 'play', 'size' => 12])</span>
                </a>
            @else
                @include('arcade._card', ['game' => $game])
            @endif
        @endforeach
    </div>
</section>
