<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Admin') – {{ config('app.name') }}</title>
    @include('partials.theme-head')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ @filemtime(public_path('css/admin.css')) }}">
    @stack('head')
</head>
<body>
<div class="shell">
    <aside class="side">
        <a class="brand" href="{{ route('dashboard') }}">
            <span class="brand-mark">@include('partials.icon', ['name' => 'play', 'size' => 14])</span>
            {{ config('app.name') }}
        </a>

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
</body>
</html>
