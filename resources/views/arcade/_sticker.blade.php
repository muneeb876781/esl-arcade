{{-- One game tile. Needs: $game --}}
@php
    $thumb = $game->thumbnail ? Storage::disk('public')->url($game->thumbnail) : null;
    $tint  = (($game->id ?? 0) % 5);
    $isNew = $game->created_at && $game->created_at->gt(now()->subDays(14));
@endphp
<a class="sticker" href="{{ route('arcade.game', $game->slug) }}"
   data-name="{{ Str::lower($game->name . ' ' . $game->category) }}">
    <div class="sticker-art {{ $thumb ? '' : 'tint-' . $tint }}"
         @if ($thumb) style="background-image: url('{{ $thumb }}')" @endif>
        @unless ($thumb)
            <span class="letter" aria-hidden="true">{{ Str::upper(Str::substr($game->name, 0, 1)) }}</span>
        @endunless
        @if ($isNew)
            <span class="badge-new">New</span>
        @endif
        <span class="play-dot" aria-hidden="true">@include('partials.icon', ['name' => 'play', 'size' => 18])</span>
    </div>
    <h3 class="sticker-name">{{ $game->name }}</h3>
    <div class="counts">
        <span title="{{ number_format($game->plays_count) }} plays">@include('partials.icon', ['name' => 'plays', 'size' => 15]) {{ \App\Models\Game::shortNumber($game->plays_count) }}</span>
        <span title="{{ number_format($game->likes_count) }} likes">@include('partials.icon', ['name' => 'heart', 'size' => 14]) {{ \App\Models\Game::shortNumber($game->likes_count) }}</span>
    </div>
</a>
