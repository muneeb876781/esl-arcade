<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Upload too large – {{ config('gamehub.brand_title') }}</title>
    @include('partials.favicon')
    @include('partials.theme-head')
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ @filemtime(public_path('css/admin.css')) }}">
</head>
<body>
<div class="login-page">
    <div class="login-card" style="max-width: 560px;">
        <div class="login-body">
            <span class="brand-mark" style="width: 44px; height: 44px; border-radius: 12px; background: var(--warn-soft); color: var(--warn);">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 16V4M7 9l5-5 5 5M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg>
            </span>
            <h1>The file is too big for this server</h1>
            <p>PHP stopped the upload before it reached Game Hub. Its current limits are:</p>

            <table style="margin-bottom: 20px;">
                <tr><td><code>upload_max_filesize</code></td><td class="num"><b>{{ $upload_max_filesize }}</b></td></tr>
                <tr><td><code>post_max_size</code></td><td class="num"><b>{{ $post_max_size }}</b></td></tr>
            </table>

            <p style="margin-bottom: 8px;">To upload big games (Unity builds up to {{ config('gamehub.unity_max_zip_mb') }} MB), open:</p>
            <p><code>{{ $ini }}</code></p>
            <p style="margin-bottom: 8px;">set these lines, then restart the server (<code>php artisan serve</code>, or Apache in XAMPP):</p>
<pre class="events" style="height: auto; margin-bottom: 24px;">upload_max_filesize = 110M
post_max_size = 120M
memory_limit = 256M
max_execution_time = 300
max_input_time = 300</pre>

            <a class="btn btn-primary" href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/admin/games') }}">Go back</a>
        </div>
    </div>
</div>
</body>
</html>
