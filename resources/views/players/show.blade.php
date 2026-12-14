@extends('layouts.admin')

@section('title', $player->displayName())

@php
    $typeNames = [
        'earn' => 'Earned', 'bonus' => 'Bonus', 'claim' => 'Claimed', 'convert' => 'Converted',
        'refund' => 'Refund', 'admin' => 'Admin',
    ];
@endphp

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $player->displayName() }}
            <span class="badge {{ ['active' => 'live', 'frozen' => 'warn', 'banned' => 'off'][$player->status] ?? 'off' }}" style="vertical-align: middle;">{{ ucfirst($player->status) }}</span>
        </h1>
        <p><a href="{{ route('players.index') }}">Players</a> / #{{ $player->id }} · joined {{ $player->created_at?->format('j M Y') }}</p>
    </div>
</div>

<div class="panel">
    <h2>Wallets <small>One per app. Credits in an app’s wallet only convert to that app.</small></h2>
    @if ($wallets->isEmpty())
        <div class="empty-state"><strong>No wallet yet</strong>A wallet is made when the player first plays or signs in.</div>
    @else
        <div class="table-wrap">
            <table>
                <thead><tr><th>Wallet</th><th>Credits</th><th>Earned today</th><th>Earned all time</th><th>Converted</th><th>Streak</th><th></th></tr></thead>
                <tbody>
                    @foreach ($wallets as $row)
                        @php $w = $row['wallet']; @endphp
                        <tr>
                            <td><b>{{ $w->label() }}</b></td>
                            <td><b>{{ number_format($w->credits) }}</b></td>
                            <td>{{ number_format($row['today']) }}</td>
                            <td>{{ number_format($w->lifetime_earned) }}</td>
                            <td>{{ number_format($w->lifetime_converted) }}</td>
                            <td>{{ $w->streak_days ? $w->streak_days . ' day' . ($w->streak_days == 1 ? '' : 's') : '—' }}</td>
                            <td class="actions-cell"><a class="btn btn-soft btn-sm" href="{{ route('players.show', [$player, 'wallet' => $w->app_id ? $w->client?->public_id : 'tnz']) }}#history">History</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div class="split">
    <div class="panel">
        <h2>Account</h2>
        <dl class="kv">
            <dt>Email</dt><dd>{{ $player->email ?? '—' }}</dd>
            @forelse ($player->identities as $i)
                <dt>{{ $i->client?->name ?? 'App' }}</dt><dd>{{ $i->identifier }} <span class="muted">linked {{ $i->created_at?->format('j M Y') }}</span></dd>
            @empty
                <dt>Apps</dt><dd class="muted">None linked</dd>
            @endforelse
            <dt>Last seen</dt><dd>{{ $player->last_seen_at?->diffForHumans() ?? 'Never' }}</dd>
            <dt>Matches</dt><dd>{{ number_format($matches) }} counted
                @if ($flagged) · <span style="color: var(--danger);">{{ $flagged }} flagged</span> @endif
            </dd>
        </dl>
    </div>

    <div class="panel">
        <h2>Adjust credits</h2>
        <form method="POST" action="{{ route('players.adjust', $player) }}">
            @csrf
            <label for="wallet" style="margin-top: 0;">Wallet</label>
            <select id="wallet" name="wallet">
                @forelse ($wallets as $row)
                    <option value="{{ $row['wallet']->app_id ? $row['wallet']->client?->public_id : 'tnz' }}" @selected($walletApp === $row['wallet']->app_id)>{{ $row['wallet']->label() }} ({{ number_format($row['wallet']->credits) }})</option>
                @empty
                    <option value="tnz">{{ config('gamehub.brand_title') }}</option>
                @endforelse
            </select>
            <div class="row">
                <div>
                    <label for="amount">Amount</label>
                    <input type="number" id="amount" name="amount" placeholder="50 or -50" required>
                    <div class="hint">Use a minus to remove.</div>
                </div>
                <div>
                    <label for="reason">Reason</label>
                    <input type="text" id="reason" name="reason" maxlength="200" placeholder="Compensation for failed match" required>
                </div>
            </div>
            <button class="btn btn-primary btn-sm" type="submit">Apply</button>
        </form>

        <form method="POST" action="{{ route('players.status', $player) }}" style="margin-top: 20px; display: flex; gap: 8px; align-items: flex-end;">
            @csrf
            <div style="flex: 1;">
                <label for="status">Status</label>
                <select id="status" name="status" style="margin: 0;">
                    <option value="active" @selected($player->status === 'active')>Active</option>
                    <option value="frozen" @selected($player->status === 'frozen')>Frozen: can play, can’t earn or convert</option>
                    <option value="banned" @selected($player->status === 'banned')>Banned: can’t sign in</option>
                </select>
            </div>
            <button class="btn btn-soft btn-sm" type="submit">Change</button>
        </form>
    </div>
</div>

@include('partials.date-filter')

<div class="panel" id="history">
    <h2>Credit history
        <small>
            @if ($walletApp === null) All wallets @else {{ optional($wallets->first(fn ($r) => $r['wallet']->app_id === $walletApp))['wallet']?->label() }} · <a href="{{ route('players.show', $player) }}#history">show all</a> @endif
        </small>
    </h2>
    @if ($history->isEmpty())
        <div class="empty-state"><strong>No credits yet</strong>Credits show here as the player earns, claims and converts.</div>
    @else
        <div class="table-wrap">
            <table>
                <thead><tr><th>When</th><th>What</th><th>Wallet</th><th>Credits</th><th>Balance</th></tr></thead>
                <tbody>
                    @foreach ($history as $t)
                        <tr>
                            <td class="muted" style="font-size: 13px; white-space: nowrap;">{{ $t->created_at?->format('j M, H:i') }}</td>
                            <td>{{ $t->note ?: ($typeNames[$t->type] ?? $t->type) }} <span class="muted" style="font-size: 12px;">{{ $typeNames[$t->type] ?? $t->type }}</span></td>
                            <td class="muted" style="font-size: 13px;">{{ $t->app_id ? (optional($wallets->first(fn ($r) => $r['wallet']->app_id === $t->app_id))['wallet']?->label() ?? 'App #' . $t->app_id) : config('gamehub.brand_title') }}</td>
                            <td class="{{ $t->amount >= 0 ? 'amount-plus' : 'amount-minus' }}">{{ $t->amount >= 0 ? '+' : '' }}{{ number_format($t->amount) }}</td>
                            <td>{{ number_format($t->balance_after) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('partials.pager', ['items' => $history])
    @endif
</div>

<div class="split">
    <div class="panel">
        <h2>Recent play</h2>
        @if ($sessions->isEmpty())
            <div class="empty-state"><strong>No play yet</strong></div>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Game</th><th>Time</th><th>Credits</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($sessions as $s)
                            <tr>
                                <td>{{ $s->game?->name ?? 'Removed game' }}<div class="muted" style="font-size: 12px;">{{ $s->started_at?->format('j M, H:i') }} · {{ $s->client?->name ?? config('gamehub.brand_title') }}</div></td>
                                <td>{{ gmdate($s->active_seconds >= 3600 ? 'G:i:s' : 'i:s', $s->active_seconds) }}</td>
                                <td>{{ $s->credits ?: '—' }}</td>
                                <td>
                                    @if ($s->flag)<span class="badge warn" title="{{ $s->flag }}">Flagged</span>
                                    @elseif ($s->counted)<span class="badge live">Match</span>@endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="panel">
        <h2>Conversions</h2>
        @if ($conversions->isEmpty())
            <div class="empty-state"><strong>No conversions yet</strong></div>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>App</th><th>Credits</th><th>Got</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach ($conversions as $c)
                            <tr>
                                <td>{{ $c->client?->name }}<div class="muted" style="font-size: 12px;">{{ $c->identifier }} · {{ $c->created_at?->format('j M, H:i') }}</div></td>
                                <td>{{ number_format($c->credits) }}</td>
                                <td>{{ number_format($c->coins) }} {{ $c->client?->coin_name }}</td>
                                <td>@include('conversions._status', ['status' => $c->status])</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
