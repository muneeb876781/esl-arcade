@extends('layouts.arcade')

@section('title', 'Sign in')

@php $isPhone = $client->identifier_type !== 'text'; @endphp

@section('content')
<div class="wrap auth-page">
    <div class="auth-card">
        @include('player._steps', ['step' => 1, 'label' => $isPhone ? 'Your number' : $client->identifier_label])

        @if ($arcadeApp)
            <h1>Sign in</h1>
            <p class="auth-sub">Enter your {{ $client->identifier_label }}. {{ $client->name }} texts you a code, no password needed.</p>
        @else
            <h1>Sign in with {{ $client->name }}</h1>
            <p class="auth-sub">{{ $client->name }} will text you a code. Your {{ $client->name }} account gets linked, so you can turn credits into {{ $client->coin_name }}.</p>
        @endif

        @include('player._errors')

        <form method="POST" action="{{ route('player.app-login', $client) }}" class="form" id="number-form">
            @csrf
            <label for="identifier">{{ $client->identifier_label }}</label>
            @if ($isPhone)
                <div class="phone-field">
                    <span class="phone-prefix" aria-hidden="true">@include('partials.icon', ['name' => 'phone', 'size' => 18])</span>
                    <input type="tel" id="identifier" name="identifier" value="{{ old('identifier') }}" required maxlength="20"
                           autocomplete="off" inputmode="tel" placeholder="03XX XXXXXXX" autofocus>
                </div>
                <span class="field-hint">Your 11-digit number, starting with 03. A code comes by SMS.</span>
            @else
                <input type="text" id="identifier" name="identifier" value="{{ old('identifier') }}" required maxlength="150" autocomplete="off" autofocus>
            @endif

            <button class="btn btn-primary btn-lg btn-block" type="submit">Send code</button>
        </form>

        @unless ($arcadeApp)
            <p class="auth-foot"><a href="{{ route('player.login') }}">Other ways to sign in</a></p>
        @endunless
    </div>
</div>
@endsection

@push('scripts')
<script>
    // one tap: no double "Send code"
    document.getElementById('number-form').addEventListener('submit', function (e) {
        var b = e.target.querySelector('button[type="submit"]');
        b.disabled = true;
        b.textContent = 'Sending code…';
    });
</script>
@endpush
