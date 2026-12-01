<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Log in – {{ config('app.name') }}</title>
    @include('partials.theme-head')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ @filemtime(public_path('css/admin.css')) }}">
</head>
<body>
<div class="login-page">
    <div class="login-tools">@include('partials.theme-toggle')</div>
    <div class="login-card">
        <div class="login-body">
            <span class="brand-mark" style="width: 44px; height: 44px; border-radius: 12px;">@include('partials.icon', ['name' => 'play', 'size' => 20])</span>
            <h1>{{ config('app.name') }} admin</h1>
            <p>Log in to manage games and API keys.</p>

            @if ($errors->any())
                <div class="alert err" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ url('/admin/login') }}">
                @csrf
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">

                <label for="password">Password</label>
                <input type="password" id="password" name="password" required autocomplete="current-password">

                <label class="check"><input type="checkbox" name="remember" value="1"> Keep me logged in</label>

                <button class="btn btn-primary btn-block" type="submit" style="margin-top: 28px; height: 44px;">Log in</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
