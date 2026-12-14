@extends('layouts.admin')

@section('title', 'Games')

@section('content')
<div class="page-head">
    <div>
        <h1>Games</h1>
        <p>{{ $games->count() }} {{ Str::plural('game', $games->count()) }}. Lower order numbers show first in the arcade.</p>
    </div>
    <div class="actions">
        <a class="btn btn-primary" href="{{ route('games.create') }}">@include('partials.icon', ['name' => 'upload', 'size' => 16]) Upload game</a>
    </div>
</div>

@include('partials.date-filter')

<div class="panel">
    @if ($games->isEmpty())
        <div class="empty-state">
            <strong>No games yet</strong>
            Upload a zip with an index.html to publish your first game.
            <p><a class="btn btn-primary" href="{{ route('games.create') }}">Upload game</a></p>
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Game</th>
                        <th>Category</th>
                        <th>Live version</th>
                        <th>Status</th>
                        <th class="num">Plays <small class="muted" style="font-weight: 400;">{{ Str::lower($range['label']) }}</small></th>
                        <th class="num">All time</th>
                        <th class="num">Likes</th>
                        <th class="num">Order</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($games as $game)
                        @php $live = $game->liveVersion(); @endphp
                        <tr>
                            <td>
                                <div class="game-cell">
                                    @include('admin._thumb', ['game' => $game])
                                    <div>
                                        <a href="{{ route('games.show', $game) }}">{{ $game->name }}</a>
                                        <small>{{ $game->slug }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $game->category ? Str::title($game->category) : '—' }}</td>
                            <td>
                                @if ($live)
                                    v{{ $live->version }}
                                    @unless ($live->has_bridge_calls)
                                        <span class="badge warn" title="This version never calls GameBridge.gameOver">No score</span>
                                    @endunless
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                @if ($game->is_active)
                                    <span class="badge live">Live</span>
                                @else
                                    <span class="badge off">Hidden</span>
                                @endif
                                @if ($game->is_featured)
                                    <span class="badge star">Featured</span>
                                @endif
                            </td>
                            <td class="num">{{ number_format($rangePlays[$game->id] ?? 0) }}</td>
                            <td class="num muted">{{ number_format($game->plays_count) }}</td>
                            <td class="num">{{ number_format($game->likes_count) }}</td>
                            <td class="num">{{ $game->sort_order }}</td>
                            <td class="num" style="white-space: nowrap;">
                                <a class="btn btn-soft btn-sm" href="{{ route('games.show', $game) }}">Manage</a>
                                <form class="inline" method="POST" action="{{ route('games.toggle', $game) }}">
                                    @csrf
                                    <button class="btn btn-soft btn-sm" type="submit">{{ $game->is_active ? 'Hide' : 'Publish' }}</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
