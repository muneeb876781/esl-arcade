@extends('layouts.arcade')

@section('title', 'Your wallet')

@php
    $linked = $player->identities->keyBy('api_client_id');
    $capPct = $summary['daily_cap'] > 0 ? min(100, (int) round($summary['earned_today'] / $summary['daily_cap'] * 100)) : null;
@endphp

@section('content')
<div class="wrap account">
    @include('player._errors')

    {{-- wallet --}}
    <section class="wallet-hero">
        <div class="wh-main">
            <span class="wh-label">Your credits</span>
            <span class="wh-balance">@include('partials.icon', ['name' => 'coin', 'size' => 34]) {{ number_format($wallet->credits) }}</span>
            <span class="wh-sub">Hi {{ $player->displayName() }} · {{ number_format($wallet->lifetime_earned) }} earned so far · {{ number_format($wallet->lifetime_converted) }} sent to {{ $arcadeApp ? $arcadeApp->name : 'apps' }}</span>
        </div>
        <div class="wh-stats">
            <div class="wh-stat">
                <span>Earned today</span>
                <b>{{ number_format($summary['earned_today']) }}@if ($summary['daily_cap'] > 0)<small> / {{ number_format($summary['daily_cap']) }}</small>@endif</b>
                @if ($capPct !== null)
                    <span class="progress" aria-hidden="true"><span style="width: {{ $capPct }}%"></span></span>
                @endif
            </div>
            <div class="wh-stat">
                <span>Streak</span>
                <b class="streak">@include('partials.icon', ['name' => 'flame', 'size' => 18]) {{ $summary['streak'] }} {{ $summary['streak'] === 1 ? 'day' : 'days' }}</b>
            </div>
        </div>
    </section>

    @if ($summary['nudge'])
        <div class="nudge" role="status">@include('partials.icon', ['name' => 'gift', 'size' => 16]) {{ $summary['nudge'] }}</div>
    @endif
    @unless ($summary['earning_on'])
        <div class="nudge nudge-muted">Earning is paused right now. Your credits are safe.</div>
    @endunless

    {{-- convert: the main thing on this page --}}
    @php $convertApps = $apps->where('convert_enabled', true)->filter(fn ($a) => $a->credit_url)->values(); @endphp
    @if ($convertApps->count())
        @include('player._convert')
    @endif

    <div class="account-grid">
        <div class="account-main">
            {{-- goals --}}
            @if (count($summary['goals']))
                <section class="panel-card">
                    <h2>Today’s goals</h2>
                    @include('player._goals', ['goals' => $summary['goals'], 'signedIn' => true])
                </section>
            @endif

            {{-- history --}}
            <section class="panel-card">
                <h2>Credit history</h2>
                @if ($history->isEmpty())
                    <p class="muted">Nothing yet. Play a game to earn your first credits.</p>
                @else
                    <ul class="ledger">
                        @foreach ($history as $t)
                            <li>
                                <span class="ledger-what"><b>{{ $t->note ?: ucfirst($t->type) }}</b><span>{{ $t->created_at?->diffForHumans() }}</span></span>
                                <span class="ledger-amount {{ $t->amount < 0 ? 'minus' : 'plus' }}">{{ $t->amount > 0 ? '+' : '' }}{{ number_format($t->amount) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        <aside class="account-side">
            {{-- linked apps --}}
            <section class="panel-card">
                <h2>{{ $canLink ? 'Your apps' : 'Your account' }}</h2>
                @error('link')<div class="form-error" role="alert">{{ $message }}</div>@enderror
                @forelse ($apps as $app)
                    @php $identity = $linked->get($app->id); @endphp
                    <div class="app-row">
                        <span class="app-name"><b>{{ $app->name }}</b>
                            <span class="muted">{{ $identity ? $identity->identifier : 'Not linked' }}</span></span>
                        @if ($identity)
                            <span class="linked">@include('partials.icon', ['name' => 'check', 'size' => 14]) Linked</span>
                        @endif
                    </div>
                    @if (!$identity && $canLink)
                        <form method="POST" action="{{ route('account.link', $app) }}" class="link-form">
                            @csrf
                            <label for="link-{{ $app->id }}" class="sr-only">{{ $app->name }} {{ $app->identifier_label }}</label>
                            <input type="text" id="link-{{ $app->id }}" name="identifier" placeholder="{{ $app->identifier_label }}" maxlength="150" required>
                            <button class="btn btn-soft" type="submit">Link</button>
                        </form>
                    @endif
                @empty
                    <p class="muted">No apps to link yet.</p>
                @endforelse
            </section>

            @if ($conversions->count())
                <section class="panel-card">
                    <h2>Sent to apps</h2>
                    <ul class="ledger">
                        @foreach ($conversions as $c)
                            <li>
                                <span class="ledger-what"><b>{{ number_format($c->coins) }} {{ $c->client?->coin_name }} · {{ $c->client?->name }}</b>
                                    <span>{{ $c->created_at?->diffForHumans() }} · {{ number_format($c->credits) }} credits</span></span>
                                <span class="pill pill-{{ $c->status }}">{{ ucfirst($c->status === 'failed' ? 'refunded' : $c->status) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            {{-- profile --}}
            <section class="panel-card">
                <h2>Profile</h2>
                <form method="POST" action="{{ route('account.profile') }}" class="form">
                    @csrf
                    <label for="p-name">Name</label>
                    <input type="text" id="p-name" name="name" value="{{ old('name', $player->name) }}" maxlength="100">
                    @unless ($arcadeApp)   {{-- app arcades sign in with the app only --}}
                    <label for="p-email">Email</label>
                    <input type="email" id="p-email" name="email" value="{{ old('email', $player->email) }}" maxlength="150" placeholder="Add an email to sign in with a password">
                    <label for="p-pass">{{ $player->password ? 'New password' : 'Password' }}</label>
                    <input type="password" id="p-pass" name="password" minlength="8" autocomplete="new-password" placeholder="{{ $player->password ? 'Leave empty to keep it' : 'At least 8 characters' }}">
                    <label for="p-pass2">Repeat password</label>
                    <input type="password" id="p-pass2" name="password_confirmation" minlength="8" autocomplete="new-password">
                    @endunless
                    <button class="btn btn-soft" type="submit">Save profile</button>
                </form>
                <form method="POST" action="{{ route('player.logout') }}" class="logout-form">
                    @csrf
                    <button class="btn btn-outline btn-block" type="submit">Sign out</button>
                </form>
            </section>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
@include('player._convert-modals')
@include('player._convert-js')
@endpush
