{{--
| An app's own arcade look (ESL Arcade, ZVL Games...): fixed light/dark, the app's colours
| and heading font, set in Admin > API keys > Edit > Arcade. Needs: $app (ApiClient)
--}}
@php
    $dark = $app->theme_mode === 'dark';
    $ink = $dark ? '#ffffff' : '#000000';            // mixed into colours for borders and hovers
    $font = array_key_exists((string) $app->theme_font, \App\Models\ApiClient::FONTS) ? $app->theme_font : '';

    // header: the app's own colour (ESL navy, ZVL lime). Text colour: set, or white/dark by brightness.
    $header = $app->theme_header;
    $headerText = $app->theme_header_text;
    if ($header && !$headerText) {
        [$r, $g, $b] = sscanf($header, '#%02x%02x%02x');
        $headerText = (0.2126 * $r + 0.7152 * $g + 0.0722 * $b) / 255 > 0.6 ? '#1f2328' : '#ffffff';
    }
    // a header the same colour as the buttons gets light buttons (ZVL: white "Sign in" on green)
    $sameAsButtons = $header && $app->theme_accent && strtolower($header) === strtolower($app->theme_accent);
@endphp
<script>document.documentElement.setAttribute('data-theme', '{{ $dark ? 'dark' : 'light' }}'); window.ghToggleTheme = function () {};</script>
@if ($font)
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family={{ urlencode($font) }}:wght@500;600;700&display=swap">
@endif
<style>
    html[data-theme] {
        @if ($app->theme_bg) --bg: {{ $app->theme_bg }}; @endif
        @if ($app->theme_card)
            --surface: {{ $app->theme_card }};
            --raised: color-mix(in srgb, {{ $app->theme_card }} 90%, {{ $ink }});
            --line: color-mix(in srgb, {{ $app->theme_card }} 86%, {{ $ink }});
            --line-strong: color-mix(in srgb, {{ $app->theme_card }} 74%, {{ $ink }});
        @endif
        @if ($app->theme_accent)
            --accent: {{ $app->theme_accent }};
            --accent-hover: color-mix(in srgb, {{ $app->theme_accent }} 86%, {{ $dark ? '#ffffff' : '#000000' }});
            --accent-soft: color-mix(in srgb, {{ $app->theme_accent }} 16%, transparent);
        @endif
        @if ($app->theme_on_accent) --on-accent: {{ $app->theme_on_accent }}; @endif
        --highlight: {{ $app->theme_highlight ?: ($app->theme_accent ?: 'var(--accent)') }};
        @if ($font) --font-head: "{{ $font }}", var(--font); @endif
    }
    @if ($header)
        .app-arcade .topbar-main {
            --header-text: {{ $headerText }};
            background: {{ $header }};
            color: {{ $headerText }};
        }
        .app-arcade .topbar { border-bottom: 0; }
        .app-arcade .topbar-main .app-logo-text { color: var(--header-text); }
        .app-arcade .topbar-main .search { background: color-mix(in srgb, var(--header-text) 14%, {{ $header }}); color: color-mix(in srgb, var(--header-text) 75%, transparent); }
        .app-arcade .topbar-main .search:focus-within { background: var(--surface); color: var(--muted); border-color: transparent; }
        .app-arcade .topbar-main .search input { color: var(--header-text); }
        .app-arcade .topbar-main .search input::placeholder { color: color-mix(in srgb, var(--header-text) 70%, transparent); }
        .app-arcade .topbar-main .search:focus-within input { color: var(--text); }
        .app-arcade .topbar-main .icon-btn, .app-arcade .topbar-main .search-close { color: var(--header-text); }
        .app-arcade .topbar-main .back-app { color: var(--header-text); border-color: color-mix(in srgb, var(--header-text) 35%, transparent); }
        @if ($sameAsButtons)
            .app-arcade .topbar-main .btn-primary { background: var(--header-text); color: {{ $header }}; }
            .app-arcade .topbar-main .btn-primary:hover { background: color-mix(in srgb, var(--header-text) 88%, {{ $header }}); }
        @endif
        .app-arcade .catbar { border-top: 0; border-bottom: 1px solid var(--line); }
    @endif
    @if ($font || $app->theme_caps)
        h1, h2, h3, .hero-title, .card-name {
            @if ($font) font-family: var(--font-head); font-weight: 600; @endif
            @if ($app->theme_caps) text-transform: uppercase; letter-spacing: .02em; @endif
        }
    @endif
</style>
