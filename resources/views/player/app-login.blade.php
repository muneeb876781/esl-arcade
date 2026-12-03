@extends('layouts.arcade')

@section('title', 'Sign in with ' . $client->name)

@section('content')
<div class="wrap auth-page">
    <div class="auth-card">
        @if ($arcadeApp)
            <h1>Sign in</h1>
            <p class="auth-sub">Enter your {{ $client->identifier_label }}. {{ $client->name }} will send you a one-time code.</p>
        @else
            <h1>Sign in with {{ $client->name }}</h1>
            <p class="auth-sub">{{ $client->name }} will send you a one-time code. Your {{ $client->name }} account is linked, so you can turn credits into {{ $client->coin_name }}.</p>
        @endif

        @include('player._errors')

        <form method="POST" action="{{ route('player.app-login', $client) }}" class="form">
            @csrf
            <label for="identifier">{{ $client->identifier_label }}</label>
            <input type="text" id="identifier" name="identifier" value="{{ old('identifier') }}" required maxlength="150" autofocus
                   inputmode="{{ str_contains(strtolower($client->identifier_label), 'mobile') || str_contains(strtolower($client->identifier_label), 'phone') ? 'tel' : 'text' }}">

            <button class="btn btn-primary btn-lg btn-block" type="submit">Send code</button>
        </form>

        @unless ($arcadeApp)
            <p class="auth-foot"><a href="{{ route('player.login') }}">Other ways to sign in</a></p>
        @endunless
    </div>
</div>
@endsection
