@extends('layouts.arcade')

@section('title', 'Create account')

@section('content')
<div class="wrap auth-page">
    <div class="auth-card">
        <h1>Create your account</h1>
        <p class="auth-sub">Free. Your credits are saved to your wallet from your first game.</p>

        @include('player._errors')

        <form method="POST" action="{{ route('player.register') }}" class="form">
            @csrf
            <label for="name">Name</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" required maxlength="100" autocomplete="name" autofocus>

            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email">

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
            <span class="field-hint">At least 8 characters.</span>

            <label for="password_confirmation">Repeat password</label>
            <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password">

            <button class="btn btn-primary btn-lg btn-block" type="submit">Create account</button>
        </form>

        @include('player._apps', ['apps' => $apps])

        <p class="auth-foot">Already have an account? <a href="{{ route('player.login') }}">Sign in</a></p>
    </div>
</div>
@endsection
