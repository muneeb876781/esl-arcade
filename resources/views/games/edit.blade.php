@extends('layouts.admin')

@section('title', 'Edit ' . $game->name)

@section('content')
<div class="page-head">
    <div>
        <h1>Edit {{ $game->name }}</h1>
        <p>Link name: <code>{{ $game->slug }}</code></p>
    </div>
</div>

<form method="POST" action="{{ route('games.update', $game) }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')

    <div class="cols">
        <div class="panel">
            <h2>Details</h2>

            <label for="name">Name</label>
            <input type="text" id="name" name="name" value="{{ old('name', $game->name) }}" required>

            <label for="description">Description</label>
            <textarea id="description" name="description">{{ old('description', $game->description) }}</textarea>

            <div class="row">
                <div>
                    <label for="category">Category</label>
                    <input type="text" id="category" name="category" value="{{ old('category', $game->category) }}">
                </div>
                <div>
                    <label for="orientation">Screen</label>
                    <select id="orientation" name="orientation">
                        <option value="portrait" @selected(old('orientation', $game->orientation) === 'portrait')>Portrait (phone upright)</option>
                        <option value="landscape" @selected(old('orientation', $game->orientation) === 'landscape')>Landscape (wide)</option>
                    </select>
                </div>
            </div>

            <div class="row">
                <div>
                    <label for="sort_order">Order</label>
                    <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $game->sort_order) }}">
                </div>
                <div>
                    <label class="check" style="margin-top: 38px;">
                        <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $game->is_featured))> Feature on the arcade home
                    </label>
                </div>
            </div>
        </div>

        <div class="panel">
            <h2>Credits</h2>
            <label class="check" style="margin-top: 0;">
                <input type="checkbox" name="earning_enabled" value="1" @checked(old('earning_enabled', $game->earning_enabled ?? true))> Players earn TNZ credits in this game
            </label>
            <div class="row" style="margin-top: 12px;">
                <div>
                    <label for="min_seconds">Shortest match that counts <span class="muted">(seconds)</span></label>
                    <input type="number" id="min_seconds" name="min_seconds" min="0" max="3600" value="{{ old('min_seconds', $game->min_seconds) }}" placeholder="Default: {{ app(\App\Services\EconomyService::class)->setting('min_match_seconds') }}">
                    <div class="hint">Raise it for long games, lower it for quick ones.</div>
                </div>
                <div>
                    <label class="check" style="margin-top: 38px;">
                        <input type="checkbox" name="lower_is_better" value="1" @checked(old('lower_is_better', $game->lower_is_better))> Lower score is better <span class="muted" style="font-weight: 400;">(times, moves)</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="panel">
            <h2>Images</h2>

            <label for="thumbnail">Thumbnail</label>
            <div style="display: flex; gap: 14px; align-items: center;">
                @include('admin._thumb', ['game' => $game, 'lg' => true])
                <input type="file" id="thumbnail" name="thumbnail" accept="image/*,.avif,.jfif,.svg">
            </div>

            <label for="banner">Banner</label>
            @if ($game->banner)
                <img src="{{ $game->banner_url }}" alt="" style="width: 100%; max-width: 360px; border-radius: 10px; margin-bottom: 8px; border: 1px solid var(--line);">
            @endif
            <input type="file" id="banner" name="banner" accept="image/*,.avif,.jfif,.svg">

            <p class="hint" style="margin-top: 18px;">PNG, JPG, WebP, AVIF, GIF, SVG or BMP. Thumbnail up to 2 MB, banner up to 4 MB. To change the game itself, upload a new version on the game page.</p>
        </div>
    </div>

    <p style="margin-top: 22px; display: flex; gap: 10px;">
        <button class="btn btn-primary" type="submit">Save changes</button>
        <a class="btn btn-soft" href="{{ route('games.show', $game) }}">Cancel</a>
    </p>
</form>
@endsection
