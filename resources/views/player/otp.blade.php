@extends('layouts.arcade')

@section('title', 'Enter your code')

@php
    // 923295733571 -> 0329 ••• 3571
    $shown = preg_match('/^92(3\d{2})\d{3}(\d{4})$/', (string) $otp->identifier, $m) ? '0' . $m[1] . ' ••• ' . $m[2] : $otp->identifier;
    $isConvert = $otp->purpose === 'convert';
    $credits = (int) ($otp->payload['credits'] ?? 0);
    [$coins, $used] = $isConvert ? app(\App\Services\EconomyService::class)->quote($client, $credits) : [0, 0];
    $startAgain = $otp->purpose === 'login' ? route('player.app-login', $client) : route('account');
@endphp

@section('content')
<div class="wrap auth-page">
    <div class="auth-card">
        @if ($otp->purpose === 'login')
            @include('player._steps', ['step' => 2, 'label' => $client->identifier_type !== 'text' ? 'Your number' : $client->identifier_label])
        @endif

        @if ($isConvert)
            <h1>Confirm your conversion</h1>
            <div class="cv-receipt cv-receipt-lg">
                <span><small>You send</small><b>{{ number_format($used) }}</b> credits</span>
                @include('partials.icon', ['name' => 'next', 'size' => 18])
                <span><small>You get</small><b>{{ number_format($coins) }}</b> {{ $client->coin_name }}</span>
            </div>
            <p class="auth-sub">{{ $client->name }} texted a code to <b>{{ $shown }}</b>. Enter it to send.</p>
        @else
            <h1>Enter the code</h1>
            <p class="auth-sub">We texted a code to <b>{{ $shown }}</b>
                @if ($otp->purpose === 'login') · <a href="{{ route('player.app-login', $client) }}">Change number</a>@endif
            </p>
        @endif

        @include('player._errors')

        @if (!$otp->isUsable())
            <div class="form-error" role="alert">This code has expired.</div>
            <a class="btn btn-primary btn-lg btn-block" href="{{ $startAgain }}">Get a new code</a>
        @else
            <form method="POST" action="{{ route('player.otp', $otp->token) }}" class="form"
                  @if ($isConvert) data-convert-otp data-credits="{{ $used }}" data-coins="{{ $coins }}" data-coin="{{ $client->coin_name }}" data-app="{{ $client->name }}" @endif>
                @csrf
                <label for="otp" class="sr-only">Code</label>
                <input type="text" id="otp" name="otp" required maxlength="8" inputmode="numeric" pattern="[0-9]*"
                       autocomplete="one-time-code" autofocus class="otp-input" placeholder="••••">
                <span class="field-hint">The code works for 5 minutes.</span>

                <button class="btn btn-primary btn-lg btn-block" type="submit">{{ $isConvert ? 'Confirm and send' : 'Sign in' }}</button>
            </form>

            @if ($otp->purpose === 'login')
                {{-- resend: same number, new code (after 30 seconds) --}}
                <form method="POST" action="{{ route('player.app-login', $client) }}" class="resend">
                    @csrf
                    <input type="hidden" name="identifier" value="{{ $otp->identifier }}">
                    <button type="submit" class="link-btn" id="resend" disabled data-wait="{{ max(0, 30 - (int) $otp->created_at?->diffInSeconds(now())) }}">Send a new code</button>
                </form>
            @else
                <p class="auth-foot"><a href="{{ $startAgain }}">Didn’t get a code? Start again</a></p>
            @endif
        @endif
    </div>
</div>
@endsection

@push('scripts')
@if ($isConvert)
    @include('player._convert-modals', ['converted' => null, 'wallet' => null])
    @include('player._convert-js')
@endif
<script>
    (function () {
        var otp = document.getElementById('otp');
        if (otp) otp.addEventListener('input', function () { otp.value = otp.value.replace(/\D+/g, ''); });

        var resend = document.getElementById('resend');
        if (!resend) return;
        var left = +resend.dataset.wait;
        function tick() {
            if (left <= 0) { resend.disabled = false; resend.textContent = 'Send a new code'; return; }
            resend.textContent = 'Send a new code in ' + left + 's';
            left--;
            setTimeout(tick, 1000);
        }
        tick();
    })();
</script>
@endpush
