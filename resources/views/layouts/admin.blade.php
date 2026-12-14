<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Admin') – {{ config('gamehub.brand_title') }}</title>
    @include('partials.favicon')
    @include('partials.theme-head')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ @filemtime(public_path('css/admin.css')) }}">
    @stack('head')
</head>
<body>
<div class="shell">
    <aside class="side">
        <a class="brand" href="{{ route('dashboard') }}" aria-label="{{ config('gamehub.brand_title') }} dashboard">@include('partials.logo', ['height' => 22])</a>

        <nav class="nav" aria-label="Admin">
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'on' : '' }}">
                @include('partials.icon', ['name' => 'chart', 'size' => 20]) Dashboard
            </a>
            <a href="{{ route('games.index') }}" class="{{ request()->routeIs('games.*') ? 'on' : '' }}">
                @include('partials.icon', ['name' => 'grid', 'size' => 20]) Games
            </a>
            <a href="{{ route('clients.index') }}" class="{{ request()->routeIs('clients.*') ? 'on' : '' }}">
                @include('partials.icon', ['name' => 'key', 'size' => 20]) API keys
            </a>
            <a href="{{ route('economy.index') }}" class="{{ request()->routeIs('economy.*') ? 'on' : '' }}">
                @include('partials.icon', ['name' => 'coin', 'size' => 20]) Economy
            </a>
            <a href="{{ route('players.index') }}" class="{{ request()->routeIs('players.*') ? 'on' : '' }}">
                @include('partials.icon', ['name' => 'users', 'size' => 20]) Players
            </a>
            <a href="{{ route('conversions.index') }}" class="{{ request()->routeIs('conversions.*') ? 'on' : '' }}">
                @include('partials.icon', ['name' => 'swap', 'size' => 20]) Conversions
            </a>
            <a href="{{ route('docs') }}" target="_blank" rel="noopener">
                @include('partials.icon', ['name' => 'book', 'size' => 20]) API docs
            </a>
            <a href="{{ route('home') }}" target="_blank" rel="noopener">
                @include('partials.icon', ['name' => 'external', 'size' => 20]) View arcade
            </a>
        </nav>

        <div class="side-foot">
            <div class="who">{{ auth()->user()->email }}</div>
            <div class="side-row">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-soft btn-sm btn-block" type="submit">Log out</button>
                </form>
                @include('partials.theme-toggle')
            </div>
        </div>
    </aside>

    <main class="main">
        @if (session('success'))
            <div class="alert ok" role="status">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="alert err" role="alert">{{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert err" role="alert">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        @yield('content')
    </main>
</div>
@stack('scripts')
<script>
    // picking a preset applies it at once; "Custom dates" shows the two date boxes
    document.addEventListener('change', function (e) {
        if (!e.target.matches('[data-date-range]')) return;
        var box = e.target.form.querySelector('.date-custom');
        var custom = e.target.value === 'custom';
        box.hidden = !custom;
        box.querySelectorAll('input').forEach(function (i) { i.disabled = !custom; });
        if (!custom) e.target.form.submit();
    });
</script>
</body>
</html>
