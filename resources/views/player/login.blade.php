@extends('layouts.arcade')

@section('title', 'Sign in')

@section('content')
<div class="wrap auth-page">
    <div class="auth-card">
        <h1>Sign in</h1>

        @if ($arcadeApp)
            {{-- an app's arcade without its own sign-in: players come in from the app --}}
            <p class="auth-sub">Open the games from the {{ $arcadeApp->name }} app and you’ll be signed in here automatically.</p>
            @if ($arcadeApp->app_url)
                <a class="btn btn-primary btn-lg btn-block" href="{{ $arcadeApp->app_url }}">Open {{ $arcadeApp->name }}</a>
            @endif
        @else
        <p class="auth-sub">Earn credits while you play and turn them into coins in your apps.</p>

        @include('player._errors')

        <form method="POST" action="{{ route('player.login') }}" class="form">
            @csrf
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">

            <label class="check"><input type="checkbox" name="remember" value="1" checked> Keep me signed in</label>

            <button class="btn btn-primary btn-lg btn-block" type="submit">Sign in</button>
        </form>

        @include('player._apps', ['apps' => $apps])

        <p class="auth-foot">New here? <a href="{{ route('player.register') }}">Create an account</a></p>
        @endif
    </div>
</div>
@endsection
