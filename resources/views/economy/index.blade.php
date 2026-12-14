@extends('layouts.admin')

@section('title', 'Economy')

@php
    $groups = [
        'Automatic'        => ['play_time', 'match', 'discovery', 'personal_best', 'daily_login', 'streak', 'signup', 'link_app'],
        'Players claim'    => ['daily_goal', 'milestone'],
        'Boosts'           => ['boost'],
    ];
@endphp

@section('content')
<div class="page-head">
    <div>
        <h1>Economy</h1>
        <p>How players earn credits, and how much. Credits turn into app coins at each app’s rate (API keys → Edit).</p>
    </div>
    <div class="actions">
        <a class="btn btn-primary" href="{{ route('economy.rules.create') }}">@include('partials.icon', ['name' => 'gift', 'size' => 16]) New reward</a>
    </div>
</div>

@include('partials.date-filter')

@php $when = Str::lower($range['label'][0]) . substr($range['label'], 1); @endphp
<div class="stats">
    <div class="stat hot"><div class="n">{{ number_format($stats['issued']) }}</div><div class="l">Credits earned, {{ $when }}</div></div>
    <div class="stat"><div class="n">{{ number_format($stats['converted']) }}</div><div class="l">Credits converted, {{ $when }}</div></div>
    <div class="stat"><div class="n">{{ number_format($stats['active']) }}<span class="muted" style="font-size: 16px; font-weight: 500;"> of {{ number_format($stats['players']) }}</span></div><div class="l">Players who played, {{ $when }}</div></div>
    <div class="stat"><div class="n">{{ number_format($stats['new_players']) }}</div><div class="l">New players, {{ $when }}</div></div>
    <div class="stat"><div class="n">{{ \App\Models\Game::shortNumber($stats['outstanding']) }}</div><div class="l">Credits in wallets now</div></div>
</div>

@if (count($stats['by_app']) > 1)
    <div class="panel">
        <h2>By wallet <small>Players from each app earn into that app’s wallet. The same rules below apply to every wallet.</small></h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Wallet</th><th>Players</th><th>Credits in wallets</th><th>Earned, {{ $when }}</th></tr></thead>
                <tbody>
                    @foreach ($stats['by_app'] as $row)
                        <tr>
                            <td><b>{{ $row['name'] }}</b></td>
                            <td>{{ number_format($row['players']) }}</td>
                            <td>{{ number_format($row['credits']) }}</td>
                            <td>{{ number_format($row['earned']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

<form method="POST" action="{{ route('economy.settings') }}" class="panel">
    @csrf
    @method('PUT')
    <h2>Settings <small>Days reset at midnight, {{ config('gamehub.economy_timezone') }}</small></h2>

    <label class="check" style="margin-top: 0;">
        <input type="checkbox" name="earning_enabled" value="1" @checked($settings['earning_enabled'])>
        Earning is on <span class="muted" style="font-weight: 400;">— turn off to pause all earning (games still work)</span>
    </label>
    <label class="check">
        <input type="checkbox" name="guest_preview" value="1" @checked($settings['guest_preview'])>
        Show guests what they would have earned <span class="muted" style="font-weight: 400;">— “Sign in to keep them”</span>
    </label>

    <div class="row row-4" style="margin-top: 14px;">
        <div>
            <label for="daily_cap">Daily cap per player</label>
            <input type="number" id="daily_cap" name="daily_cap" min="0" value="{{ old('daily_cap', $settings['daily_cap']) }}" required>
            <div class="hint">Most credits a player can earn a day. 0 = no cap.</div>
        </div>
        <div>
            <label for="min_match_seconds">Shortest match that counts</label>
            <input type="number" id="min_match_seconds" name="min_match_seconds" min="0" value="{{ old('min_match_seconds', $settings['min_match_seconds']) }}" required>
            <div class="hint">Seconds. A game can set its own.</div>
        </div>
        <div>
            <label for="max_matches_per_hour">Most matches an hour</label>
            <input type="number" id="max_matches_per_hour" name="max_matches_per_hour" min="1" value="{{ old('max_matches_per_hour', $settings['max_matches_per_hour']) }}" required>
            <div class="hint">Above this, matches earn nothing and are flagged.</div>
        </div>
        <div>
            <label for="new_player_days">“New players” means</label>
            <input type="number" id="new_player_days" name="new_player_days" min="1" value="{{ old('new_player_days', $settings['new_player_days']) }}" required>
            <div class="hint">Days since sign-up, for rules aimed at new players.</div>
        </div>
    </div>
    <button class="btn btn-primary" type="submit" style="margin-top: 16px;">Save settings</button>
</form>

@foreach ($groups as $label => $types)
    @php $list = $rules->whereIn('type', $types); @endphp
    <div class="panel">
        <h2>{{ $label }} <small>{{ $list->where('is_active', true)->count() }} on</small></h2>
        @if ($list->isEmpty())
            <div class="empty-state"><strong>None yet</strong>
                <a href="{{ route('economy.rules.create', ['type' => $types[0]]) }}">Add {{ strtolower(\App\Models\RewardRule::TYPES[$types[0]]) }}</a></div>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Reward</th><th>Type</th><th>Gives</th><th>Limits</th><th>When</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($list as $rule)
                            <tr>
                                <td><b>{{ $rule->name }}</b>@if ($rule->description)<div class="muted" style="font-size: 12px;">{{ $rule->description }}</div>@endif</td>
                                <td>{{ $rule->typeLabel() }}</td>
                                <td>
                                    @if ($rule->type === 'boost')
                                        ×{{ rtrim(rtrim(number_format($rule->multiplier, 2), '0'), '.') }}{{ $rule->game ? ' on ' . $rule->game->name : '' }}
                                    @elseif ($rule->type === 'play_time')
                                        {{ $rule->amount }} per {{ $rule->every_minutes }} min
                                    @elseif ($rule->type === 'streak')
                                        {{ $rule->amount }} × streak day{{ $rule->target ? ' (max ' . $rule->target . ')' : '' }}
                                    @elseif ($rule->needsClaim())
                                        {{ $rule->amount }} at {{ $rule->target }} {{ \App\Models\RewardRule::METRICS[$rule->metric] ?? '' }}{{ $rule->category ? ' (' . $rule->category . ')' : '' }}
                                    @else
                                        {{ $rule->amount }}
                                    @endif
                                </td>
                                <td class="muted">{{ $rule->daily_cap ? 'max ' . $rule->daily_cap . '/day' : '—' }}{{ $rule->audience === 'new' ? ' · new players' : '' }}{{ $rule->audience === 'app' ? ' · one app' : '' }}</td>
                                <td class="muted" style="font-size: 12px;">
                                    @if ($rule->days || $rule->time_from)
                                        {{ $rule->days ? collect(explode(',', $rule->days))->map(fn ($d) => ['', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'][$d] ?? $d)->join(', ') : 'Every day' }}
                                        {{ $rule->time_from ? substr($rule->time_from, 0, 5) . '–' . substr($rule->time_to, 0, 5) : '' }}<br>
                                    @endif
                                    {{ $rule->starts_at ? 'From ' . $rule->starts_at->format('j M') : '' }}{{ $rule->ends_at ? ' until ' . $rule->ends_at->format('j M') : '' }}
                                    @unless ($rule->days || $rule->time_from || $rule->starts_at || $rule->ends_at) Always @endunless
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('economy.rules.toggle', $rule) }}">
                                        @csrf
                                        <button class="badge {{ $rule->is_active ? 'live' : 'off' }}" type="submit" style="border: 0; cursor: pointer;" title="Click to turn {{ $rule->is_active ? 'off' : 'on' }}">{{ $rule->is_active ? 'On' : 'Off' }}</button>
                                    </form>
                                </td>
                                <td class="actions-cell">
                                    <a class="btn btn-soft btn-sm" href="{{ route('economy.rules.edit', $rule) }}">Edit</a>
                                    <form method="POST" action="{{ route('economy.rules.destroy', $rule) }}" onsubmit="return confirm('Delete “{{ addslashes($rule->name) }}”?');" style="display: inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-soft btn-sm" type="submit">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endforeach
@endsection
