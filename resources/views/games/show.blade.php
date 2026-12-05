@extends('layouts.admin')

@section('title', $game->name)

@section('content')
@php $phpLimit = app(\App\Services\GameService::class)->phpUploadLimitBytes(); @endphp
<div class="page-head">
    <div class="game-cell">
        @include('admin._thumb', ['game' => $game, 'lg' => true])
        <div>
            <h1>{{ $game->name }}</h1>
            <p>
                @if ($game->is_active)
                    <span class="badge live">Live</span>
                @else
                    <span class="badge off">Hidden</span>
                @endif
                @if ($game->is_featured)
                    <span class="badge star">Featured</span>
                @endif
                <span class="muted">{{ $game->category ? Str::title($game->category) : 'No category' }}</span>
            </p>
        </div>
    </div>
    <div class="actions">
        @if ($live && $game->is_active)
            <a class="btn btn-soft" href="{{ route('arcade.game', $game->slug) }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'external', 'size' => 16]) Open in arcade</a>
        @endif
        <a class="btn btn-soft" href="{{ route('games.edit', $game) }}">Edit details</a>
        <form class="inline" method="POST" action="{{ route('games.toggle', $game) }}">
            @csrf
            <button class="btn btn-soft" type="submit">{{ $game->is_active ? 'Hide' : 'Publish' }}</button>
        </form>
        <form class="inline" method="POST" action="{{ route('games.destroy', $game) }}"
              onsubmit="return confirm(@js('Delete ' . $game->name . ' with all its versions, plays and likes?'));">
            @csrf
            @method('DELETE')
            <button class="btn btn-danger" type="submit">Delete</button>
        </form>
    </div>
</div>

@if ($live && $live->engine === 'unity' && $live->compression === 'brotli')
    <div class="alert warn">
        This Unity build uses Brotli (.br) compression. Browsers only accept it over <b>HTTPS</b>, so it won't load on a plain
        <code>http://</code> address. For local testing, build with Gzip or turn on "Decompression Fallback" in Unity's Player Settings.
    </div>
@endif

@if ($live && !$live->has_bridge_calls)
    <div class="alert warn">
        v{{ $live->version }} never calls <code>GameBridge.gameOver()</code>, so apps won't receive scores from it.
        See docs/GAME-INTEGRATION.md.
    </div>
@endif

<div class="stats">
    <div class="stat hot">
        <div class="n">{{ number_format($game->plays_count) }}</div>
        <div class="l">Plays, all time</div>
    </div>
    <div class="stat">
        <div class="n">{{ number_format($plays7d) }}</div>
        <div class="l">Plays, last 7 days</div>
    </div>
    <div class="stat">
        <div class="n">{{ number_format($game->likes_count) }}</div>
        <div class="l">Likes</div>
    </div>
    <div class="stat">
        <div class="n">{{ $live ? 'v' . $live->version : '—' }}</div>
        <div class="l">Live version</div>
    </div>
</div>

<div class="cols cols-preview">
    {{-- Preview + bridge tester --}}
    <div class="panel">
        <h2>Preview <small>plays don't count here</small></h2>
        @if ($previewUrl)
            @php
                $w = $game->orientation === 'landscape' ? 560 : 315;
                $h = $game->orientation === 'landscape' ? 315 : 560;
            @endphp
            {{-- strict sandbox: the game runs on the admin domain, so it must not see the admin session --}}
            <iframe id="preview" class="preview-frame" src="{{ $previewUrl }}" sandbox="allow-scripts allow-pointer-lock"
                    title="Preview of {{ $game->name }}"
                    style="width: {{ $w }}px; max-width: 100%; aspect-ratio: {{ $w }} / {{ $h }};"></iframe>

            <div class="tools">
                <button class="btn btn-soft btn-sm" type="button" onclick="sendToGame('PAUSE')">Pause</button>
                <button class="btn btn-soft btn-sm" type="button" onclick="sendToGame('RESUME')">Resume</button>
                <button class="btn btn-soft btn-sm" type="button" onclick="sendToGame('MUTE')">Mute</button>
                <button class="btn btn-soft btn-sm" type="button" onclick="sendToGame('UNMUTE')">Unmute</button>
                <button class="btn btn-soft btn-sm" type="button" onclick="document.getElementById('preview').src = document.getElementById('preview').src">Restart</button>
            </div>
            <div class="hint">Messages from the game, newest first</div>
            <pre id="events" class="events" style="width: {{ $w }}px; max-width: 100%;"></pre>
        @else
            <div class="empty-state"><strong>No version uploaded</strong>Upload a zip or an .html file on the right.</div>
        @endif
    </div>

    <div class="stack">
        <div class="panel">
            <h2>Plays per day <small>last 14 days</small></h2>
            @php $max = max(1, max($chart)); @endphp
            <div class="bars" style="height: 130px;" role="img" aria-label="Plays per day for the last 14 days">
                @foreach ($chart as $date => $plays)
                    @php $d = \Carbon\Carbon::parse($date); @endphp
                    <div class="bar {{ $loop->last ? 'today' : '' }}" title="{{ $d->format('D j M') }}: {{ number_format($plays) }} plays">
                        <i style="height: {{ max(2, round($plays / $max * 100)) }}%"></i>
                        <span>{{ $loop->last ? 'Today' : $d->format('j') }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="panel">
            <h2>Plays by app <small>last 7 days</small></h2>
            @php $byTotal = max(1, array_sum($byClient)); @endphp
            @if (!array_sum($byClient))
                <div class="empty-state" style="padding: 16px;">No plays in the last 7 days.</div>
            @else
                <ul class="rank">
                    @foreach ($byClient as $clientId => $n)
                        @php $c = $clients->firstWhere('id', $clientId); @endphp
                        <li style="grid-template-columns: minmax(0, 1fr) auto;">
                            <div>
                                <span style="color: var(--text); font-weight: 500;">{{ $clientId ? ($c->name ?? 'Deleted app') : 'Public arcade' }}</span>
                                <div class="meter"><i style="width: {{ round($n / $byTotal * 100) }}%"></i></div>
                            </div>
                            <span class="val">{{ number_format($n) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="panel">
            <h2>Links</h2>
            <div class="links">
                <div>
                    <div class="lbl">Arcade page (player and details)</div>
                    <div class="mono">{{ route('arcade.game', $game->slug) }}</div>
                </div>
                <div>
                    <div class="lbl">API: game details</div>
                    <div class="mono">GET {{ url('/api/games/' . $game->slug) }}</div>
                </div>
                <div>
                    <div class="lbl">API: link to load the game in an app</div>
                    <div class="mono">GET {{ url('/api/games/' . $game->slug . '/launch') }}?user_ref=…</div>
                </div>
            </div>
            <p class="hint" style="margin-top: 14px;">Game links are signed and expire after {{ config('gamehub.launch_hours', 6) }} hours, so apps request a fresh one with their <code>X-API-KEY</code> each time a user opens the game.</p>
        </div>

        <div class="panel">
            <h2>Upload new version</h2>
            <form method="POST" action="{{ route('games.versions.upload', $game) }}" enctype="multipart/form-data">
                @csrf
                <label for="engine">Game type</label>
                <select id="engine" name="engine">
                    <option value="html5" @selected(($live->engine ?? 'html5') === 'html5')>HTML5 (up to {{ config('gamehub.max_zip_mb') }} MB)</option>
                    <option value="unity" @selected(($live->engine ?? null) === 'unity')>Unity WebGL (up to {{ config('gamehub.unity_max_zip_mb') }} MB)</option>
                </select>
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
                <label for="notes">What changed?</label>
                <input type="text" id="notes" name="notes" placeholder="Fixed level 3, new sounds">
                <button class="btn btn-primary" type="submit" style="margin-top: 16px;">@include('partials.icon', ['name' => 'upload', 'size' => 16]) Upload and make live</button>
            </form>
        </div>
    </div>
</div>

<div class="panel" style="margin-top: 22px;">
    <h2>Versions</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Version</th><th>Type</th><th class="num">Files</th><th class="num">Size</th><th>Score</th><th>Notes</th><th>Uploaded</th><th></th></tr>
            </thead>
            <tbody>
                @foreach ($game->versions as $v)
                    <tr>
                        <td>
                            <b>v{{ $v->version }}</b>
                            @if ($v->version === $game->current_version)
                                <span class="badge live">Live</span>
                            @endif
                        </td>
                        <td>
                            @if ($v->engine === 'unity')
                                <span class="badge star">Unity{{ $v->compression && $v->compression !== 'none' ? ', ' . $v->compression : '' }}</span>
                            @else
                                <span class="badge off">HTML5</span>
                            @endif
                        </td>
                        <td class="num">{{ $v->file_count }}</td>
                        <td class="num">{{ number_format($v->size_bytes / 1024 / 1024, 2) }} MB</td>
                        <td>
                            @if ($v->has_bridge_calls)
                                <span class="badge live">Reports score</span>
                            @else
                                <span class="badge warn">No score</span>
                            @endif
                        </td>
                        <td>{{ $v->notes ?: '—' }}</td>
                        <td>
                            {{ $v->created_at?->format('j M Y, H:i') }}
                            <div class="muted">{{ $v->uploader?->name }}</div>
                        </td>
                        <td class="num" style="white-space: nowrap;">
                            <a class="btn btn-soft btn-sm" href="{{ route('games.preview', ['game' => $game, 'version' => $v]) }}" target="_blank" rel="noopener">Preview</a>
                            @if ($v->version !== $game->current_version)
                                <form class="inline" method="POST" action="{{ route('games.versions.rollback', ['game' => $game, 'version' => $v]) }}">
                                    @csrf
                                    <button class="btn btn-soft btn-sm" type="submit">Make live</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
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
<script>
    var frame = document.getElementById('preview');
    var log = document.getElementById('events');

    function addLog(dir, data) {
        if (!log) return;
        var time = new Date().toLocaleTimeString();
        log.textContent = time + ' ' + dir + ' ' + JSON.stringify(data) + '\n' + log.textContent;
    }

    function sendToGame(type, data) {
        if (!frame) return;
        var msg = { type: type };
        if (data) msg.data = data;
        frame.contentWindow.postMessage(msg, '*');
        addLog('→', msg);
    }

    window.addEventListener('message', function (e) {
        if (!frame || e.source !== frame.contentWindow) return;
        addLog('←', e.data);

        // act like a real app: answer READY with INIT
        if (e.data && e.data.type === 'GAME_READY') {
            sendToGame('INIT', { user_name: 'Admin preview', test: true });
        }
    });
</script>
@endpush
