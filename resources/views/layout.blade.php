<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Game Hub') · Game Hub</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; background: #f4f5f7; color: #1d2433; font-size: 14px; }
        a { color: #2f5bea; text-decoration: none; }
        a:hover { text-decoration: underline; }
        header { background: #111827; color: #fff; padding: 0 24px; display: flex; align-items: center; gap: 24px; height: 56px; }
        header .brand { font-weight: 700; font-size: 16px; color: #fff; }
        header nav { display: flex; gap: 18px; flex: 1; }
        header nav a { color: #cbd5e1; }
        header nav a.active { color: #fff; font-weight: 600; }
        header form button { background: none; border: 1px solid #475569; color: #cbd5e1; padding: 6px 12px; border-radius: 6px; cursor: pointer; }
        main { max-width: 1100px; margin: 24px auto; padding: 0 16px; }
        h1 { font-size: 22px; margin: 0 0 16px; }
        h2 { font-size: 17px; margin: 0 0 12px; }
        .card { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 20px; margin-bottom: 20px; }
        .row { display: flex; gap: 20px; flex-wrap: wrap; }
        .row > * { flex: 1; min-width: 260px; }
        .between { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 10px 8px; border-bottom: 1px solid #eef0f3; vertical-align: middle; }
        th { font-size: 12px; text-transform: uppercase; color: #6b7280; letter-spacing: .03em; }
        label { display: block; font-weight: 600; margin: 12px 0 4px; }
        input[type=text], input[type=email], input[type=password], input[type=number], select, textarea {
            width: 100%; padding: 9px 10px; border: 1px solid #d1d5db; border-radius: 6px; font: inherit; background: #fff;
        }
        textarea { min-height: 80px; }
        .hint { color: #6b7280; font-size: 12px; margin-top: 3px; }
        .btn { display: inline-block; background: #2f5bea; color: #fff; border: 0; padding: 8px 14px; border-radius: 6px; cursor: pointer; font: inherit; font-weight: 600; }
        .btn:hover { text-decoration: none; opacity: .92; }
        .btn.gray { background: #e5e7eb; color: #1d2433; }
        .btn.red { background: #dc2626; }
        .btn.sm { padding: 5px 10px; font-size: 12px; }
        .inline { display: inline; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 12px; font-weight: 600; }
        .badge.green { background: #dcfce7; color: #166534; }
        .badge.gray { background: #e5e7eb; color: #374151; }
        .badge.amber { background: #fef3c7; color: #92400e; }
        .alert { padding: 12px 14px; border-radius: 8px; margin-bottom: 16px; }
        .alert.ok { background: #dcfce7; color: #166534; }
        .alert.err { background: #fee2e2; color: #991b1b; }
        .alert.warn { background: #fef3c7; color: #92400e; }
        .thumb { width: 48px; height: 48px; object-fit: cover; border-radius: 8px; background: #e5e7eb; display: block; }
        code, .mono { font-family: ui-monospace, Menlo, Consolas, monospace; font-size: 12px; background: #f3f4f6; padding: 2px 6px; border-radius: 4px; word-break: break-all; }
        .muted { color: #6b7280; }
    </style>
    @stack('head')
</head>
<body>
@auth
<header>
    <a class="brand" href="{{ route('games.index') }}">🎮 Game Hub</a>
    <nav>
        <a href="{{ route('games.index') }}" class="{{ request()->routeIs('games.*') ? 'active' : '' }}">Games</a>
        <a href="{{ route('clients.index') }}" class="{{ request()->routeIs('clients.*') ? 'active' : '' }}">API Clients</a>
    </nav>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">Logout</button>
    </form>
</header>
@endauth

<main>
    @if (session('success'))
        <div class="alert ok">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert err">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    @yield('content')
</main>

@stack('scripts')
</body>
</html>
