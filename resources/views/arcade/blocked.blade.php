<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Game unavailable</title>
    @include('partials.theme-head')
    <style>
        html { --bg: #f3f4f6; --text: #2b2f36; --muted: #5f646d; --soft: #dff0e8; --accent: #0b7f5c; color-scheme: light; }
        html[data-theme="dark"] { --bg: #202124; --text: #e8eaed; --muted: #9aa0a6; --soft: rgba(91, 185, 116, .16); --accent: #5bb974; color-scheme: dark; }
        html, body { height: 100%; margin: 0; }
        body {
            display: grid; place-items: center; padding: 24px; box-sizing: border-box;
            background: var(--bg); color: var(--text); text-align: center;
            font: 15px/1.55 "Google Sans", Roboto, system-ui, -apple-system, "Segoe UI", sans-serif;
        }
        .box { max-width: 320px; }
        .icon { width: 48px; height: 48px; margin: 0 auto 14px; border-radius: 12px; display: grid; place-items: center; background: var(--soft); color: var(--accent); }
        p { margin: 0; color: var(--muted); }
    </style>
</head>
<body>
    <div class="box">
        <div class="icon">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7.5v5M12 16.2v.1"/></svg>
        </div>
        <p>{{ $message }}</p>
    </div>
</body>
</html>
