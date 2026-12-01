@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
<div class="page-head">
    <div>
        <h1>Dashboard</h1>
        <p>How your games are doing.</p>
    </div>
    <div class="actions">
        <a class="btn btn-primary" href="{{ route('games.create') }}">@include('partials.icon', ['name' => 'upload', 'size' => 16]) Upload game</a>
    </div>
</div>

@if ($noScore->count())
    <div class="alert warn">
        {{ $noScore->count() === 1 ? '1 live game doesn\'t' : $noScore->count() . ' live games don\'t' }} report scores to apps
        ({{ $noScore->pluck('name')->join(', ') }}). They never call <code>GameBridge.gameOver()</code>.
    </div>
@endif

<div class="stats">
    <div class="stat hot">
        <div class="n">{{ number_format($stats['plays_today']) }}</div>
        <div class="l">Plays today</div>
    </div>
    <div class="stat">
        <div class="n">{{ number_format($stats['plays_7d']) }}</div>
        <div class="l">Plays, last 7 days</div>
    </div>
    <div class="stat">
        <div class="n">{{ \App\Models\Game::shortNumber($stats['plays']) }}</div>
        <div class="l">Plays, all time</div>
    </div>
    <div class="stat">
        <div class="n">{{ \App\Models\Game::shortNumber($stats['likes']) }}</div>
        <div class="l">Likes</div>
    </div>
    <div class="stat">
        <div class="n">{{ $stats['live'] }}<span class="muted" style="font-size: 16px; font-weight: 500;"> of {{ $stats['games'] }}</span></div>
        <div class="l">Games live</div>
    </div>
    <div class="stat">
        <div class="n">{{ $stats['clients'] }}</div>
        <div class="l">Active API keys</div>
    </div>
</div>

<div class="cols cols-3">
    <div class="panel">
        <h2>Plays per day <small>last 14 days</small></h2>
        @php $max = max(1, max($chart)); @endphp
        <div class="bars" role="img" aria-label="Plays per day for the last 14 days">
            @foreach ($chart as $date => $plays)
                @php $d = \Carbon\Carbon::parse($date); @endphp
                <div class="bar {{ $loop->last ? 'today' : '' }}" title="{{ $d->format('D j M') }}: {{ number_format($plays) }} plays">
                    <i style="height: {{ max(2, round($plays / $max * 100)) }}%"></i>
                    <span>{{ $loop->last ? 'Today' : $d->format('j') }}</span>
                </div>
            @endforeach
        </div>
    </div>

    <div class="panel">
        <h2>Most played</h2>
        @if ($topGames->isEmpty() || $topGames->first()->plays_count === 0)
            <div class="empty-state"><strong>No plays yet</strong>Plays appear here once people open a game.</div>
        @else
            @php $top = max(1, $topGames->first()->plays_count); @endphp
            <ol class="rank">
                @foreach ($topGames as $g)
                    <li>
                        @include('admin._thumb', ['game' => $g])
                        <div>
                            <a href="{{ route('games.show', $g) }}">{{ $g->name }}</a>
                            <div class="meter"><i style="width: {{ round($g->plays_count / $top * 100) }}%"></i></div>
                        </div>
                        <span class="val">{{ \App\Models\Game::shortNumber($g->plays_count) }}</span>
                    </li>
                @endforeach
            </ol>
        @endif
    </div>
</div>

<div class="cols cols-three" style="margin-top: 20px;">
    <div class="panel">
        <h2>Plays by app <small>last 7 days</small></h2>
        @php $byTotal = max(1, array_sum($byClient)); arsort($byClient); @endphp
        @if (!array_sum($byClient))
            <div class="empty-state"><strong>No plays this week</strong>Plays from the arcade and each app show here.</div>
        @else
            <ul class="rank">
                @foreach ($byClient as $clientId => $n)
                    @php $c = $clients->firstWhere('id', $clientId); @endphp
                    <li style="grid-template-columns: minmax(0, 1fr) auto;">
                        <div>
                            <span style="color: var(--text); font-weight: 500;">{{ $clientId ? ($c->name ?? 'Deleted app') : 'Public arcade' }}</span>
                            <div class="meter"><i style="width: {{ round($n / $byTotal * 100) }}%"></i></div>
                        </div>
                        <span class="val">{{ number_format($n) }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="panel">
        <h2>Most liked</h2>
        @if ($mostLiked->isEmpty())
            <div class="empty-state"><strong>No likes yet</strong>Players can like games on the arcade page or through the API.</div>
        @else
            @php $topLikes = max(1, $mostLiked->first()->likes_count); @endphp
            <ol class="rank">
                @foreach ($mostLiked as $g)
                    <li>
                        @include('admin._thumb', ['game' => $g])
                        <div>
                            <a href="{{ route('games.show', $g) }}">{{ $g->name }}</a>
                            <div class="meter rose"><i style="width: {{ round($g->likes_count / $topLikes * 100) }}%"></i></div>
                        </div>
                        <span class="val">{{ \App\Models\Game::shortNumber($g->likes_count) }}</span>
                    </li>
                @endforeach
            </ol>
        @endif
    </div>

    <div class="panel">
        <h2>Recent uploads</h2>
        @if ($recentUploads->isEmpty())
            <div class="empty-state"><strong>Nothing uploaded yet</strong><a href="{{ route('games.create') }}">Upload your first game</a></div>
        @else
            <div class="table-wrap">
                <table>
                    <tbody>
                        @foreach ($recentUploads as $v)
                            @continue(!$v->game)
                            <tr>
                                <td>
                                    <div class="game-cell">
                                        @include('admin._thumb', ['game' => $v->game])
                                        <div>
                                            <a href="{{ route('games.show', $v->game) }}">{{ $v->game->name }}</a>
                                            <small>v{{ $v->version }}{{ $v->notes ? ': ' . Str::limit($v->notes, 40) : '' }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td class="num muted">{{ $v->created_at?->diffForHumans() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
