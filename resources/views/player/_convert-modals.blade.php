{{--
| Conversion pop-ups.
|  1) "Sending…" while the request runs (opened by the convert form / the OTP form)
|  2) the result after the page reloads: $converted (a Conversion) or null
--}}
<div class="cv-modal" id="cv-sending" role="dialog" aria-modal="true" aria-labelledby="cv-sending-title" hidden>
    <div class="cv-dialog">
        <div class="cv-travel" aria-hidden="true">
            <span class="cv-pill">@include('partials.icon', ['name' => 'coin', 'size' => 20]) <b data-m-send>0</b></span>
            <span class="cv-track"><i></i><i></i><i></i><i></i></span>
            <span class="cv-pill cv-pill-app"><b data-m-get>0</b></span>
        </div>
        <h2 id="cv-sending-title" data-m-title>Sending your credits…</h2>
        <p class="muted" data-m-text>Hold on, this takes a few seconds.</p>
        <ol class="cv-steps">
            <li class="on" data-m-step>Credits taken from your wallet</li>
            <li data-m-step>Sent to the app</li>
            <li data-m-step>Coins added</li>
        </ol>
    </div>
</div>

@if (!empty($converted))
    @php $ok = $converted->status === 'completed'; $c = $converted->client; @endphp
    <div class="cv-modal is-open" id="cv-result" role="dialog" aria-modal="true" aria-labelledby="cv-result-title">
        <div class="cv-dialog {{ $ok ? 'cv-ok' : 'cv-fail' }}">
            <button type="button" class="cv-close" data-close aria-label="Close">@include('partials.icon', ['name' => 'close', 'size' => 18])</button>
            <div class="cv-badge" aria-hidden="true">@include('partials.icon', ['name' => $ok ? 'check' : 'close', 'size' => 30])</div>
            @if ($ok)
                <h2 id="cv-result-title"><span class="cv-count" data-to="{{ $converted->coins }}">{{ number_format($converted->coins) }}</span> {{ $c?->coin_name }} added</h2>
                <p class="muted">They’re in your {{ $c?->name }} account{{ $converted->identifier ? ' (' . $converted->identifier . ')' : '' }}.</p>
            @else
                <h2 id="cv-result-title">{{ $c?->name }} didn’t accept it right now</h2>
                <p class="muted">Nothing was lost: your {{ number_format($converted->credits) }} credits are back in your wallet. Try again in a few minutes.</p>
            @endif
            <div class="cv-receipt">
                <span><small>Sent</small><b>{{ number_format($converted->credits) }}</b> credits</span>
                @include('partials.icon', ['name' => 'next', 'size' => 18])
                <span><small>{{ $ok ? 'Received' : 'Would get' }}</small><b>{{ number_format($converted->coins) }}</b> {{ $c?->coin_name }}</span>
            </div>
            <p class="cv-left">Credits left: <b>{{ number_format($wallet->credits) }}</b></p>
            <div class="cv-actions">
                @if ($ok && $c && $arcadeApp && $arcadeApp->id === $c->id)
                    @php $back = (session('from_app.client_id') == $c->id ? session('from_app.url') : null) ?: $c->app_url; @endphp
                    @if ($back)<a class="btn btn-outline" href="{{ $back }}">Open {{ $c->name }}</a>@endif
                @endif
                <button type="button" class="btn btn-primary" data-close>{{ $ok ? 'Great' : 'OK' }}</button>
            </div>
        </div>
    </div>
@endif
