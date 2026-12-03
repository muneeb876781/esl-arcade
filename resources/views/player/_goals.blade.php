{{-- Goals with progress + Claim. Needs: $goals, $signedIn --}}
<ul class="goals">
    @foreach ($goals as $g)
        <li class="goal {{ $g['claimed'] ? 'done' : '' }} {{ $g['claimable'] ? 'ready' : '' }}">
            <span class="goal-icon" aria-hidden="true">
                @if ($g['claimed'])@include('partials.icon', ['name' => 'check', 'size' => 16])@else @include('partials.icon', ['name' => $g['type'] === 'milestone' ? 'flame' : 'gift', 'size' => 16])@endif
            </span>
            <span class="goal-body">
                <span class="goal-top">
                    <b>{{ $g['rule']->name }}</b>
                    <span class="goal-reward">@include('partials.icon', ['name' => 'coin', 'size' => 14]) {{ number_format($g['rule']->amount) }}</span>
                </span>
                @if ($g['rule']->description)<span class="goal-desc">{{ $g['rule']->description }}</span>@endif
                <span class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="{{ $g['target'] }}" aria-valuenow="{{ $g['progress'] }}" aria-label="{{ $g['rule']->name }}">
                    <span style="width: {{ $g['percent'] }}%"></span>
                </span>
                <span class="goal-count">{{ $g['progress'] }} / {{ $g['target'] }} {{ \App\Models\RewardRule::METRICS[$g['rule']->metric] ?? '' }}{{ $g['type'] === 'milestone' ? ' · all time' : '' }}</span>
            </span>
            <span class="goal-action">
                @if ($g['claimed'])
                    <span class="claimed">Claimed</span>
                @elseif ($g['claimable'] && $signedIn)
                    <form method="POST" action="{{ route('account.claim', $g['rule']) }}" class="claim-form">
                        @csrf
                        <button class="btn btn-primary btn-sm" type="submit">Claim</button>
                    </form>
                @elseif ($g['claimable'])
                    <a class="btn btn-primary btn-sm" href="{{ route('player.login') }}">Sign in to claim</a>
                @endif
            </span>
        </li>
    @endforeach
</ul>
