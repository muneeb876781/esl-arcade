@extends('layouts.admin')

@section('title', 'Conversions')

@section('content')
<div class="page-head">
    <div>
        <h1>Conversions</h1>
        <p>Credits players turned into app coins. If an app doesn’t accept a conversion after 3 tries, the credits go back to the player.</p>
    </div>
</div>

<form method="GET" class="filters">
    <select name="app">
        <option value="">All apps</option>
        @foreach ($apps as $a)
            <option value="{{ $a->public_id }}" @selected(request('app') === $a->public_id)>{{ $a->name }}</option>
        @endforeach
    </select>
    <select name="status">
        <option value="">Any status</option>
        <option value="completed" @selected(request('status') === 'completed')>Delivered</option>
        <option value="failed" @selected(request('status') === 'failed')>Failed</option>
        <option value="pending" @selected(request('status') === 'pending')>Sending</option>
    </select>
    @include('partials.date-filter', ['inline' => true])
    <button class="btn btn-soft" type="submit">Filter</button>
</form>

<div class="stats">
    <div class="stat hot"><div class="n">{{ number_format($totals->n) }}</div><div class="l">Conversions</div></div>
    <div class="stat"><div class="n">{{ number_format((int) $totals->credits) }}</div><div class="l">Credits delivered</div></div>
    <div class="stat"><div class="n">{{ number_format((int) $totals->coins) }}</div><div class="l">Coins delivered</div></div>
    <div class="stat"><div class="n">{{ number_format((int) $totals->failed) }}</div><div class="l">Failed (refunded)</div></div>
</div>

<div class="panel">
    @if ($conversions->isEmpty())
        <div class="empty-state"><strong>No conversions yet</strong>They show here when players convert credits in their wallet.</div>
    @else
        <div class="table-wrap">
            <table>
                <thead><tr><th>#</th><th>When</th><th>Player</th><th>App</th><th>Credits</th><th>Coins</th><th>Rate</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach ($conversions as $c)
                        <tr>
                            <td class="muted">tnz-{{ $c->id }}</td>
                            <td class="muted" style="font-size: 13px; white-space: nowrap;">{{ $c->created_at?->format('j M, H:i') }}</td>
                            <td>@if ($c->player)<a href="{{ route('players.show', $c->player) }}">{{ $c->player->displayName() }}</a>@else — @endif</td>
                            <td>{{ $c->client?->name }}<div class="muted" style="font-size: 12px;">{{ $c->identifier }}</div></td>
                            <td>{{ number_format($c->credits) }}</td>
                            <td>{{ number_format($c->coins) }} {{ $c->client?->coin_name }}</td>
                            <td class="muted" style="font-size: 13px;">{{ $c->rate_credits }} → {{ $c->rate_coins }}</td>
                            <td>
                                @include('conversions._status', ['status' => $c->status])
                                @if ($c->status === 'failed' && $c->response)
                                    <details style="font-size: 12px; margin-top: 4px;"><summary class="muted">App said</summary><code style="word-break: break-all;">{{ $c->response }}</code></details>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('partials.pager', ['items' => $conversions])
    @endif
</div>
@endsection
