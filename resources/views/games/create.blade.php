@extends('layouts.admin')

@section('title', 'Upload game')

@section('content')
@php $phpLimit = app(\App\Services\GameService::class)->phpUploadLimitBytes(); @endphp
<div class="page-head">
    <div>
        <h1>Upload game</h1>
        <p>The game goes live in the arcade and the API as soon as the upload finishes.</p>
    </div>
</div>

<form method="POST" action="{{ route('games.store') }}" enctype="multipart/form-data">
    @csrf

    <div class="cols">
        <div class="panel">
            <h2>Details</h2>

            <label for="name">Name</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" required>

            <label for="slug">Link name</label>
            <input type="text" id="slug" name="slug" value="{{ old('slug') }}" placeholder="Made from the name, e.g. eon-dash">
            <div class="hint">Used in links like /game/eon-dash. You can't change it later.</div>

            <label for="description">Description</label>
            <textarea id="description" name="description" placeholder="One or two lines on how to play">{{ old('description') }}</textarea>

            <div class="row">
                <div>
                    <label for="category">Category</label>
                    <input type="text" id="category" name="category" value="{{ old('category') }}" placeholder="arcade, puzzle, casual">
                </div>
                <div>
                    <label for="orientation">Screen</label>
                    <select id="orientation" name="orientation">
                        <option value="portrait" @selected(old('orientation') === 'portrait')>Portrait (phone upright)</option>
                        <option value="landscape" @selected(old('orientation') === 'landscape')>Landscape (wide)</option>
                    </select>
                </div>
            </div>

            <div class="row">
                <div>
                    <label for="sort_order">Order</label>
                    <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', 0) }}">
                    <div class="hint">Lower shows first.</div>
                </div>
                <div>
                    <label class="check" style="margin-top: 38px;">
                        <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured'))> Feature on the arcade home
                    </label>
                </div>
            </div>
        </div>

        <div class="panel">
            <h2>Files</h2>

            <label>Game type</label>
            <div class="radio-cards">
                <label>
                    <input type="radio" name="engine" value="html5" @checked(old('engine', 'html5') === 'html5')>
                    <div><b>HTML5</b><span>Phaser, Construct, plain JS. Up to {{ config('gamehub.max_zip_mb') }} MB.</span></div>
                </label>
                <label>
                    <input type="radio" name="engine" value="unity" @checked(old('engine') === 'unity')>
                    <div><b>Unity WebGL</b><span>Zip the WebGL build folder. Up to {{ config('gamehub.unity_max_zip_mb') }} MB.</span></div>
                </label>
            </div>

            <label for="zip">Game file <span class="muted">(.zip, or one .html file)</span></label>
            <input type="file" id="zip" name="zip" accept=".zip,.html,.htm" required
                   data-max-bytes="{{ min(config('gamehub.max_zip_mb') * 1048576, $phpLimit) }}"
                   data-max-unity="{{ min(config('gamehub.unity_max_zip_mb') * 1048576, $phpLimit) }}"
                   data-php-bytes="{{ $phpLimit }}" data-php-label="{{ ini_get('post_max_size') }} / {{ ini_get('upload_max_filesize') }}">
            <div class="alert err" id="zip-size-error" style="margin: 10px 0 0;" hidden></div>
            @if ($phpLimit < config('gamehub.unity_max_zip_mb') * 1048576)
                <div class="alert warn" style="margin: 10px 0 0;">
                    PHP on this server accepts uploads up to <b>{{ round($phpLimit / 1048576) }} MB</b>
                    (<code>upload_max_filesize = {{ ini_get('upload_max_filesize') }}</code>, <code>post_max_size = {{ ini_get('post_max_size') }}</code>).
                    Unity builds are often bigger. Raise both in <code>{{ php_ini_loaded_file() ?: 'php.ini' }}</code> and restart the server.
                </div>
            @endif
            <div class="hint">A single .html file is uploaded as it is. A zip must contain index.html at the top (or inside one folder). For Unity, zip the folder with index.html, Build and TemplateData. PHP and server files are rejected.</div>

            <label for="notes">Version notes</label>
            <input type="text" id="notes" name="notes" value="{{ old('notes') }}" placeholder="First upload">

            <label for="thumbnail">Thumbnail</label>
            <input type="file" id="thumbnail" name="thumbnail" accept="image/*,.avif,.jfif,.svg">
            <div class="hint">Square, 512×512 works well. PNG, JPG, WebP, AVIF, GIF, SVG or BMP, up to 2 MB.</div>

            <label for="banner">Banner</label>
            <input type="file" id="banner" name="banner" accept="image/*,.avif,.jfif,.svg">
            <div class="hint">Wide, 1200×675. Shown when the game is featured. Same formats, up to 4 MB.</div>
        </div>
    </div>

    <p style="margin-top: 22px; display: flex; gap: 10px;">
        <button class="btn btn-primary" type="submit">@include('partials.icon', ['name' => 'upload', 'size' => 16]) Upload and publish</button>
        <a class="btn btn-soft" href="{{ route('games.index') }}">Cancel</a>
    </p>
</form>
@endsection

@push('scripts')
<script>
    // stop uploads that the server would reject, before waiting for them to send
    document.querySelectorAll('input[type=file][data-max-bytes]').forEach(function (input) {
        input.addEventListener('change', function () {
            var box = document.getElementById(input.id + '-size-error');
            var file = input.files && input.files[0];
            var form = input.form;
            var engine = form.querySelector('[name="engine"]:checked, select[name="engine"]');
            var isUnity = engine && engine.value === 'unity';
            var max = Number(isUnity ? input.dataset.maxUnity : input.dataset.maxBytes);
            if (file && file.size > max) {
                box.textContent = 'This file is ' + (file.size / 1048576).toFixed(1) + ' MB. The most this server accepts is '
                    + (max / 1048576).toFixed(0) + ' MB' + (Number(input.dataset.phpBytes) <= max ? ' (PHP limit in php.ini: ' + input.dataset.phpLabel + ')' : '') + '.';
                box.hidden = false;
                input.value = '';
            } else {
                box.hidden = true;
            }
        });
    });
</script>
@endpush
