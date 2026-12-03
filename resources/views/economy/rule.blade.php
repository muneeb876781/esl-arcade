@extends('layouts.admin')

@section('title', $rule->exists ? 'Edit reward' : 'New reward')

@php
    $days = old('days', $rule->days ? explode(',', $rule->days) : []);
    $dayNames = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];
    // what each type is for, shown under the type picker
    $help = [
        'signup'        => 'Paid once when a player creates an account. Not limited by the daily cap.',
        'link_app'      => 'Paid once per app when a player links their app account (ESL, ZVL...).',
        'daily_login'   => 'Paid on the first visit of each day.',
        'streak'        => 'Paid each day on top of the daily login: amount × days in a row. “Target” caps the streak days counted.',
        'play_time'     => 'Paid for active play time: amount for every N minutes. Hidden tabs don’t count.',
        'match'         => 'Paid for each finished match long enough to count.',
        'discovery'     => 'Paid the first time a player plays a game.',
        'personal_best' => 'Paid when a player beats their best score in a game (once a day per game).',
        'daily_goal'    => 'A goal for today. Players see progress and tap Claim when done. Resets daily.',
        'milestone'     => 'A one-time lifetime goal, e.g. 100 matches played. Claimed once, paid in full even past the daily cap.',
        'boost'         => 'Multiplies credits from play time and finished matches. Use with days/hours for happy hours or weekend events.',
    ];
@endphp

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $rule->exists ? $rule->name : 'New reward' }}</h1>
        <p><a href="{{ route('economy.index') }}">Economy</a> / {{ $rule->exists ? 'Edit' : 'New' }}</p>
    </div>
</div>

<form method="POST" action="{{ $rule->exists ? route('economy.rules.update', $rule) : route('economy.rules.store') }}" id="rule-form">
    @csrf
    @if ($rule->exists) @method('PUT') @endif

    <div class="panel">
        <h2>Reward</h2>
        <div class="row">
            <div>
                <label for="type">Type</label>
                <select id="type" name="type">
                    @foreach (\App\Models\RewardRule::TYPES as $key => $label)
                        <option value="{{ $key }}" @selected(old('type', $rule->type) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @foreach ($help as $key => $text)
                    <div class="hint" data-help="{{ $key }}">{{ $text }}</div>
                @endforeach
            </div>
            <div>
                <label for="name">Name players see</label>
                <input type="text" id="name" name="name" maxlength="100" value="{{ old('name', $rule->name) }}" placeholder="Play 5 matches" required>
            </div>
        </div>
        <label for="description">Short description <span class="muted">(optional)</span></label>
        <input type="text" id="description" name="description" maxlength="255" value="{{ old('description', $rule->description) }}" placeholder="Finish 5 matches today to claim">

        <div class="row" style="margin-top: 4px;">
            <div data-for="signup link_app daily_login streak play_time match discovery personal_best daily_goal milestone">
                <label for="amount">Credits</label>
                <input type="number" id="amount" name="amount" min="0" value="{{ old('amount', $rule->amount) }}">
                <div class="hint" data-for="streak">Per streak day.</div>
            </div>
            <div data-for="play_time">
                <label for="every_minutes">For every … minutes</label>
                <input type="number" id="every_minutes" name="every_minutes" min="1" value="{{ old('every_minutes', $rule->every_minutes) }}" placeholder="2">
            </div>
            <div data-for="boost">
                <label for="multiplier">Multiplier</label>
                <input type="number" id="multiplier" name="multiplier" min="1" max="10" step="0.1" value="{{ old('multiplier', $rule->multiplier) }}" placeholder="2">
                <div class="hint">2 = double credits.</div>
            </div>
        </div>

        <div class="row" data-for="daily_goal milestone streak">
            <div data-for="daily_goal milestone">
                <label for="metric">What to count</label>
                <select id="metric" name="metric">
                    @foreach (\App\Models\RewardRule::METRICS as $key => $label)
                        <option value="{{ $key }}" @selected(old('metric', $rule->metric) === $key)>{{ ucfirst($label) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="target"><span data-for="daily_goal milestone">Target</span><span data-for="streak">Most streak days counted</span></label>
                <input type="number" id="target" name="target" min="1" value="{{ old('target', $rule->target) }}" placeholder="5">
            </div>
        </div>

        <div class="row" data-for="daily_goal milestone">
            <div id="category-field">
                <label for="category">Category</label>
                <select id="category" name="category">
                    <option value="">Any</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat }}" @selected(old('category', $rule->category) === $cat)>{{ $cat }}</option>
                    @endforeach
                </select>
                <div class="hint">Only for “matches in a category”.</div>
            </div>
        </div>

        <div class="row" data-for="boost personal_best match discovery play_time">
            <div>
                <label for="game_id">Only for one game <span class="muted">(optional)</span></label>
                <select id="game_id" name="game_id">
                    <option value="">All games</option>
                    @foreach ($games as $g)
                        <option value="{{ $g->id }}" @selected((int) old('game_id', $rule->game_id) === $g->id)>{{ $g->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div class="panel">
        <h2>Who and when</h2>
        <div class="row">
            <div>
                <label for="audience">Who gets it</label>
                <select id="audience" name="audience">
                    <option value="all" @selected(old('audience', $rule->audience) === 'all')>Everyone</option>
                    <option value="new" @selected(old('audience', $rule->audience) === 'new')>New players only</option>
                    <option value="app" @selected(old('audience', $rule->audience) === 'app')>Players from one app</option>
                </select>
            </div>
            <div id="audience-app">
                <label for="audience_client_id">App</label>
                <select id="audience_client_id" name="audience_client_id">
                    @foreach ($clients as $c)
                        <option value="{{ $c->id }}" @selected((int) old('audience_client_id', $rule->audience_client_id) === $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
                <div class="hint">Only for play in this app’s arcade, paid into its wallet.</div>
            </div>
        </div>

        <label>Days <span class="muted">(none ticked = every day)</span></label>
        <div class="day-picks">
            @foreach ($dayNames as $n => $d)
                <label class="check day"><input type="checkbox" name="days[]" value="{{ $n }}" @checked(in_array((string) $n, array_map('strval', $days), true))> {{ $d }}</label>
            @endforeach
        </div>

        <div class="row row-4">
            <div>
                <label for="time_from">From time</label>
                <input type="time" id="time_from" name="time_from" value="{{ old('time_from', $rule->time_from ? substr($rule->time_from, 0, 5) : '') }}">
            </div>
            <div>
                <label for="time_to">To time</label>
                <input type="time" id="time_to" name="time_to" value="{{ old('time_to', $rule->time_to ? substr($rule->time_to, 0, 5) : '') }}">
            </div>
            <div>
                <label for="starts_at">Starts</label>
                <input type="datetime-local" id="starts_at" name="starts_at" value="{{ old('starts_at', $rule->starts_at?->format('Y-m-d\TH:i')) }}">
            </div>
            <div>
                <label for="ends_at">Ends</label>
                <input type="datetime-local" id="ends_at" name="ends_at" value="{{ old('ends_at', $rule->ends_at?->format('Y-m-d\TH:i')) }}">
            </div>
        </div>
        <div class="hint">Times are {{ config('gamehub.economy_timezone') }}. Leave empty for always.</div>

        <div class="row" style="margin-top: 8px;">
            <div data-for="play_time match discovery personal_best daily_login streak">
                <label for="daily_cap">Most credits a day from this <span class="muted">(optional)</span></label>
                <input type="number" id="daily_cap" name="daily_cap" min="1" value="{{ old('daily_cap', $rule->daily_cap) }}">
                <div class="hint">The overall daily cap still applies.</div>
            </div>
            <div>
                <label for="sort_order">Order</label>
                <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $rule->sort_order ?? 0) }}">
                <div class="hint">Lower shows first in players’ goals list.</div>
            </div>
        </div>

        <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $rule->is_active))> On</label>
    </div>

    <div style="display: flex; gap: 8px;">
        <button class="btn btn-primary" type="submit">{{ $rule->exists ? 'Save reward' : 'Add reward' }}</button>
        <a class="btn btn-soft" href="{{ route('economy.index') }}">Cancel</a>
    </div>
</form>

<script>
(function () {
    var type = document.getElementById('type');
    var metric = document.getElementById('metric');
    var audience = document.getElementById('audience');

    function refresh() {
        var t = type.value;
        document.querySelectorAll('[data-for]').forEach(function (el) {
            el.hidden = el.getAttribute('data-for').split(' ').indexOf(t) === -1;
        });
        document.querySelectorAll('[data-help]').forEach(function (el) {
            el.hidden = el.getAttribute('data-help') !== t;
        });
        document.getElementById('category-field').hidden = metric.value !== 'category_matches';
        document.getElementById('audience-app').hidden = audience.value !== 'app';
    }

    [type, metric, audience].forEach(function (el) { el.addEventListener('change', refresh); });
    refresh();
})();
</script>
@endsection
