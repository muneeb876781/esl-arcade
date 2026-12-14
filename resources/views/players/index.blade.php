@extends('layouts.admin')

@section('title', 'Players')

@section('content')
<div class="page-head">
    <div>
        <h1>Players</h1>
        <p>Everyone with a TNZ Play wallet: email sign-ups and players from your apps.</p>
    </div>
</div>

<form method="GET" class="filters">
    <input type="search" name="q" value="{{ $q }}" placeholder="Name, email, mobile number or ID">
    <select name="status">
        <option value="">Any status</option>
        @foreach (['active' => 'Active', 'frozen' => 'Frozen', 'banned' => 'Banned'] as $k => $v)
            <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
        @endforeach
    </select>
    <select name="app">
        <option value="">All wallets</option>
        <option value="tnz" @selected(request('app') === 'tnz')>{{ config('gamehub.brand_title') }}</option>
        @foreach ($apps as $a)
            <option value="{{ $a->public_id }}" @selected(request('app') === $a->public_id)>{{ $a->name }}</option>
        @endforeach
    </select>
    <select name="sort">
        <option value="">Newest first</option>
        <option value="credits" @selected(request('sort') === 'credits')>Most credits</option>
    </select>
    <span class="muted" style="align-self: center;">Joined</span>
    @include('partials.date-filter', ['inline' => true])
    <button class="btn btn-soft" type="submit">Search</button>
</form>

<div class="panel">
    @if ($players->isEmpty())
        <div class="empty-state"><strong>No players found</strong>{{ $q !== '' ? 'Try another search.' : 'Players appear here when they sign up or arrive from an app.' }}</div>
    @else
        <div class="table-wrap">
            <table>
                <thead><tr><th>Player</th><th>Signs in with</th><th>Wallets</th><th>Earned</th><th>Converted</th><th>Last seen</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach ($players as $p)
                        <tr>
                            <td><a href="{{ route('players.show', $p) }}"><b>{{ $p->displayName() }}</b></a><div class="muted" style="font-size: 12px;">#{{ $p->id }}</div></td>
                            <td style="font-size: 13px;">
                                @if ($p->email)<div>{{ $p->email }}</div>@endif
                                @foreach ($p->identities as $i)
                                    <div><span class="muted">{{ $i->client?->name }}:</span> {{ $i->identifier }}</div>
                                @endforeach
                            </td>
                            <td style="font-size: 13px;">
                                @forelse ($p->wallets->sortBy('app_id') as $w)
                                    <div><span class="muted">{{ $w->label() }}:</span> <b>{{ number_format($w->credits) }}</b></div>
                                @empty
                                    <span class="muted">—</span>
                                @endforelse
                            </td>
                            <td>{{ number_format($p->wallets->sum('lifetime_earned')) }}</td>
                            <td>{{ number_format($p->wallets->sum('lifetime_converted')) }}</td>
                            <td class="muted" style="font-size: 13px;">{{ $p->last_seen_at?->diffForHumans() ?? 'Never' }}</td>
                            <td><span class="badge {{ ['active' => 'live', 'frozen' => 'warn', 'banned' => 'off'][$p->status] ?? 'off' }}">{{ ucfirst($p->status) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('partials.pager', ['items' => $players])
    @endif
</div>
@endsection
