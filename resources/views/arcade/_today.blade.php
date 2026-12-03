{{-- "Today" card: credits, streak, goals and the nudge. Guests see a locked preview. Needs: $today --}}
@php
    $goals = collect($today['goals'])->where('type', 'daily_goal')->take(3);
    if ($goals->count() < 3) {
        $goals = $goals->merge(collect($today['goals'])->where('type', 'milestone')->take(3 - $goals->count()));
    }
@endphp
<section class="today {{ $today['signed_in'] ? '' : 'today-guest' }}" aria-labelledby="today-title">
    <div class="today-head">
        <div class="today-title">
            <h2 id="today-title">Today</h2>
            @if ($today['nudge'])<p class="today-nudge">{{ $today['nudge'] }}</p>@endif
        </div>
        @if ($today['signed_in'])
            <div class="today-stats">
                <span class="today-stat">@include('partials.icon', ['name' => 'coin', 'size' => 18])
                    <b>{{ number_format($today['earned_today']) }}</b>@if ($today['daily_cap'] > 0)<small>/ {{ number_format($today['daily_cap']) }}</small>@endif <span>earned today</span></span>
                <span class="today-stat streak">@include('partials.icon', ['name' => 'flame', 'size' => 18])
                    <b>{{ $today['streak'] }}</b> <span>day streak</span></span>
                <a class="btn btn-soft" href="{{ route('account') }}">Wallet</a>
            </div>
        @else
            <div class="today-stats">
                @if ($today['preview'] > 0)
                    <span class="today-stat">@include('partials.icon', ['name' => 'coin', 'size' => 18])
                        <span>You’d have earned <b>{{ number_format($today['preview']) }}</b> credits today</span></span>
                @else
                    <span class="today-stat"><span>{{ $arcadeApp ? 'Play games, earn credits, turn them into ' . $arcadeApp->coin_name . '.' : 'Play games, earn credits, turn them into coins in your apps.' }}</span></span>
                @endif
                <a class="btn btn-primary" href="{{ route('player.login') }}">Sign in to keep them</a>
            </div>
        @endif
    </div>

    {{-- convert nudge: enough credits -> convert now; not yet -> how many more --}}
    @if (!empty($today['convert']))
        @php $cv = $today['convert']; @endphp
        <div class="today-convert {{ $cv['ready'] ? 'is-ready' : '' }}">
            <span class="tc-icon" aria-hidden="true">@include('partials.icon', ['name' => 'coin', 'size' => 22])</span>
            @if ($cv['ready'])
                <span class="tc-text"><b>{{ number_format($cv['credits']) }} credits = {{ number_format($cv['coins']) }} {{ $cv['coin'] }}</b>
                    <small>Send them to your {{ $cv['app'] }} account now.</small></span>
                <a class="btn btn-primary" href="{{ route('account') }}#convert">Convert</a>
            @else
                <span class="tc-text"><b>Earn {{ number_format($cv['need']) }} more {{ Str::plural('credit', $cv['need']) }} to get {{ $cv['coin'] }}</b>
                    <small>{{ number_format($cv['credits']) }} of {{ number_format($cv['min']) }} credits</small>
                    <span class="progress" aria-hidden="true"><span style="width: {{ $cv['percent'] }}%"></span></span></span>
            @endif
        </div>
    @endif

    @if ($goals->count())
        @include('player._goals', ['goals' => $goals->values()->all(), 'signedIn' => $today['signed_in']])
    @endif
</section>
