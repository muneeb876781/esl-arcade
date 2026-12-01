<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#202124" media="(prefers-color-scheme: dark)">
    <title>@yield('title', config('app.name')) – {{ config('app.name') }}</title>
    <meta name="description" content="@yield('description', 'Free games you can play right in your browser.')">
    @include('partials.theme-head')
    <link rel="stylesheet" href="{{ asset('css/arcade.css') }}?v={{ @filemtime(public_path('css/arcade.css')) }}">
    @stack('head')
</head>
<body>
    <header class="topbar">
        <div class="wrap">
            <a class="logo" href="{{ route('home') }}">
                <span class="logo-mark">@include('partials.icon', ['name' => 'play', 'size' => 15])</span>
                <span><b>{{ config('app.name') }}</b></span>
            </a>

            @if (!empty($categories) && $categories->count())
                <nav class="topnav" aria-label="Categories">
                    <a href="{{ route('home') }}" class="{{ request()->routeIs('home') && empty($category) && empty($search) ? 'on' : '' }}">For you</a>
                    @foreach ($categories as $cat)
                        <a href="{{ route('home', ['category' => $cat]) }}" class="{{ ($category ?? null) === $cat ? 'on' : '' }}">{{ Str::title($cat) }}</a>
                    @endforeach
                </nav>
            @endif

            <div class="top-tools">
                <form class="search" action="{{ route('home') }}" method="GET" role="search">
                    @include('partials.icon', ['name' => 'search', 'size' => 18])
                    <label for="game-search" class="sr-only">Search games</label>
                    <input type="search" id="game-search" name="q" value="{{ $search ?? '' }}" placeholder="Search for games" autocomplete="off">
                </form>
                @include('partials.theme-toggle')
            </div>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="foot">
        <div class="wrap">Play free in your browser. No download, no sign-up.</div>
    </footer>

    @stack('scripts')
</body>
</html>
