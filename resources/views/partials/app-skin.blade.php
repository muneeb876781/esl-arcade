{{--
| An app's own arcade look (ESL Arcade, ZVL Games...): fixed light/dark, the app's colours
| and heading font, set in Admin > API keys > Edit > Arcade. Needs: $app (ApiClient)
--}}
@php
    $dark = $app->theme_mode === 'dark';
    $ink = $dark ? '#ffffff' : '#000000';            // mixed into colours for borders and hovers
    $font = array_key_exists((string) $app->theme_font, \App\Models\ApiClient::FONTS) ? $app->theme_font : '';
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
    @if ($font || $app->theme_caps)
        h1, h2, h3, .hero-title, .card-name {
            @if ($font) font-family: var(--font-head); font-weight: 600; @endif
            @if ($app->theme_caps) text-transform: uppercase; letter-spacing: .02em; @endif
        }
    @endif
</style>
