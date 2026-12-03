@extends('layouts.arcade')

@section('title', 'Enter your code')

@php
    $what = match ($otp->purpose) {
        'link'    => "link your {$client->name} account",
        'convert' => 'confirm sending ' . number_format($otp->payload['credits'] ?? 0) . " credits to {$client->name}",
        default   => 'sign in',
    };
@endphp

@section('content')
<div class="wrap auth-page">
    <div class="auth-card">
        <h1>Enter your code</h1>
        <p class="auth-sub">{{ $client->name }} sent a code to <b>{{ $otp->identifier }}</b>. Enter it to {{ $what }}.</p>

        @include('player._errors')

        @if (!$otp->isUsable())
            <div class="form-error" role="alert">This code has expired.</div>
            <a class="btn btn-primary btn-lg btn-block" href="{{ $otp->purpose === 'login' ? route('player.app-login', $client) : route('account') }}">Start again</a>
        @else
            <form method="POST" action="{{ route('player.otp', $otp->token) }}" class="form">
                @csrf
                <label for="otp">Code</label>
                <input type="text" id="otp" name="otp" required maxlength="12" inputmode="numeric" autocomplete="one-time-code" autofocus class="otp-input">
                <span class="field-hint">The code works for 5 minutes.</span>

                <button class="btn btn-primary btn-lg btn-block" type="submit">{{ $otp->purpose === 'convert' ? 'Confirm and send' : 'Continue' }}</button>
            </form>
        @endif

        <p class="auth-foot"><a href="{{ $otp->purpose === 'login' ? route('player.app-login', $client) : route('account') }}">Didn’t get a code? Start again</a></p>
    </div>
</div>
@endsection
