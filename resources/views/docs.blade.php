<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} – {{ config('app.name') }}</title>
    @include('partials.theme-head')
    <link rel="stylesheet" href="{{ asset('css/arcade.css') }}?v={{ @filemtime(public_path('css/arcade.css')) }}">
    <style>
        .docs { display: grid; grid-template-columns: 240px minmax(0, 1fr); gap: clamp(28px, 4vw, 72px); padding: 32px 0 80px; }

        .toc { position: sticky; top: 88px; align-self: start; max-height: calc(100vh - 110px); overflow: auto; }
        .toc b { display: block; font-size: 12px; color: var(--muted); font-weight: 500; margin: 0 0 8px 16px; }
        .toc a { display: block; padding: 8px 16px; border-radius: 999px; color: var(--muted); font-size: 14px; font-weight: 500; }
        .toc a:hover { color: var(--text); background: var(--raised); }
        .toc a.on { color: var(--accent); background: var(--accent-soft); }

        .doc { min-width: 0; font-size: 15.5px; line-height: 1.7; color: var(--text); }
        .doc > p, .doc > ul, .doc > ol, .doc > blockquote { max-width: 82ch; }
        .doc h1 { font-size: 36px; line-height: 1.15; letter-spacing: -.02em; margin: 0 0 14px; font-weight: 500; }
        .doc h1 + p { font-size: 17px; color: var(--muted); }
        .doc h2 { font-size: 24px; margin: 52px 0 14px; padding-top: 8px; font-weight: 500; scroll-margin-top: 84px; }
        .doc h3 { font-size: 18px; margin: 36px 0 10px; font-weight: 500; scroll-margin-top: 84px; }
        .doc .anchor { color: inherit; }
        .doc .anchor:hover { text-decoration: underline; text-decoration-color: var(--line-strong); text-underline-offset: 4px; }
        .doc p, .doc ul, .doc ol { margin: 0 0 14px; }
        .doc p, .doc li { color: var(--text); }
        .doc ul, .doc ol { padding-left: 22px; }
        .doc li { margin: 4px 0; }
        .doc a:not(.anchor) { color: var(--accent); font-weight: 500; }
        .doc a:not(.anchor):hover { text-decoration: underline; }
        .doc strong { font-weight: 600; }
        .doc hr { border: 0; border-top: 1px solid var(--line); margin: 40px 0; }

        .doc code { font: 13px "Roboto Mono", ui-monospace, "SF Mono", Menlo, Consolas, monospace; background: var(--raised); padding: 2px 6px; border-radius: 6px; color: var(--text); }
        .doc pre { position: relative; background: var(--surface); border: 1px solid var(--line); border-radius: 12px; padding: 16px 18px; overflow-x: auto; margin: 0 0 18px; }
        .doc pre code { background: none; padding: 0; font-size: 13px; line-height: 1.6; white-space: pre; }
        .copy { position: absolute; top: 8px; right: 8px; height: 30px; padding: 0 12px; border-radius: 999px; border: 1px solid var(--line-strong); background: var(--bg); color: var(--accent); font-size: 12px; font-weight: 500; cursor: pointer; opacity: 0; transition: opacity .15s ease; }
        .doc pre:hover .copy, .copy:focus-visible { opacity: 1; }
        .copy:hover { background: var(--accent-soft); }

        .doc table { width: 100%; border-collapse: collapse; margin: 0 0 20px; font-size: 14px; display: block; overflow-x: auto; }
        .doc th, .doc td { text-align: left; padding: 10px 12px; border-bottom: 1px solid var(--line); vertical-align: top; }
        .doc th { color: var(--muted); font-weight: 500; font-size: 13px; white-space: nowrap; }
        .doc td code { white-space: nowrap; }

        .doc blockquote { margin: 0 0 18px; padding: 14px 18px; border-radius: 12px; background: #fef7e0; color: #7a4a00; }
        html[data-theme="dark"] .doc blockquote { background: rgba(253, 214, 99, .12); color: #fdd663; }
        .doc blockquote p, .doc blockquote strong { margin: 0; color: inherit; }

        .doc-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 6px; color: var(--muted); font-size: 13px; }

        @media (max-width: 900px) {
            .docs { grid-template-columns: minmax(0, 1fr); padding-top: 20px; }
            .toc { position: static; max-height: none; display: flex; flex-wrap: wrap; gap: 6px; padding-bottom: 14px; border-bottom: 1px solid var(--line); }
            .toc b { flex-basis: 100%; margin: 0 0 4px; }
            .toc a { padding: 6px 12px; font-size: 13px; border: 1px solid var(--line-strong); }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="wrap">
            <a class="logo" href="{{ route('home') }}">
                <span class="logo-mark">@include('partials.icon', ['name' => 'play', 'size' => 15])</span>
                <span><b>{{ config('app.name') }}</b></span>
            </a>
            <nav class="topnav" aria-label="Site">
                <a href="{{ route('home') }}">Arcade</a>
                <a href="{{ route('docs') }}" class="on">API docs</a>
            </nav>
            <div class="top-tools">@include('partials.theme-toggle')</div>
        </div>
    </header>

    <div class="wrap">
        <div class="docs">
            <nav class="toc" aria-label="On this page">
                <b>On this page</b>
                @foreach ($toc as $item)
                    <a href="#{{ $item['id'] }}">{{ $item['text'] }}</a>
                @endforeach
            </nav>

            <article class="doc">
                <div class="doc-head">
                    <span>Base URL: <code>{{ rtrim(url('/'), '/') }}</code></span>
                </div>
                {!! $html !!}
            </article>
        </div>
    </div>

    <script>
        // copy buttons on code blocks
        document.querySelectorAll('.doc pre').forEach(function (pre) {
            var b = document.createElement('button');
            b.type = 'button'; b.className = 'copy'; b.textContent = 'Copy';
            b.addEventListener('click', function () {
                navigator.clipboard.writeText(pre.querySelector('code').innerText).then(function () {
                    b.textContent = 'Copied'; setTimeout(function () { b.textContent = 'Copy'; }, 1400);
                });
            });
            pre.appendChild(b);
        });

        // highlight the section you're reading
        var links = document.querySelectorAll('.toc a');
        var heads = Array.prototype.map.call(links, function (a) { return document.getElementById(a.getAttribute('href').slice(1)); });
        function mark() {
            var current = 0;
            heads.forEach(function (h, i) { if (h && h.getBoundingClientRect().top < 120) current = i; });
            links.forEach(function (a, i) { a.classList.toggle('on', i === current); });
        }
        document.addEventListener('scroll', mark, { passive: true }); mark();
    </script>
</body>
</html>
