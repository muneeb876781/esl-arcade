@extends('layouts.admin')

@section('title', 'Edit ' . $client->name)

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $client->name }}</h1>
        <p>Choose which games this key can load. Other games return 403 for this key.</p>
    </div>
</div>

<form method="POST" action="{{ route('clients.update', $client) }}">
    @csrf
    @method('PUT')

    <div class="panel">
        <h2>App</h2>
        <div class="row">
            <div>
                <label for="name">App name</label>
                <input type="text" id="name" name="name" value="{{ old('name', $client->name) }}" required>
            </div>
            <div>
                <label for="allowed_origins">Allowed websites</label>
                <input type="text" id="allowed_origins" name="allowed_origins" value="{{ old('allowed_origins', $client->allowed_origins) }}" placeholder="Any website">
                <div class="hint">Comma separated. Leave empty for mobile apps and servers.</div>
            </div>
        </div>
    </div>

    @php $access = old('access', $client->all_games ? 'all' : 'selected'); @endphp

    <div class="panel">
        <h2>Game access</h2>

        <div class="radio-cards">
            <label>
                <input type="radio" name="access" value="all" @checked($access === 'all') onchange="toggleGames()">
                <div><b>All games</b><span>Includes games you publish later.</span></div>
            </label>
            <label>
                <input type="radio" name="access" value="selected" @checked($access === 'selected') onchange="toggleGames()">
                <div><b>Only selected games</b><span>New games stay hidden from this key until you tick them.</span></div>
            </label>
        </div>

        <fieldset id="game-picker" style="border: 0; padding: 0; margin: 0;">
            <legend class="muted" style="margin-bottom: 10px;">Games this key can use</legend>
            @if ($games->isEmpty())
                <div class="empty-state"><strong>No games yet</strong>Upload games first, then come back to choose.</div>
            @else
                <div class="pick">
                    @foreach ($games as $g)
                        <label>
                            <input type="checkbox" name="game_ids[]" value="{{ $g->id }}" @checked(in_array($g->id, old('game_ids', $allowed)))>
                            @include('admin._thumb', ['game' => $g])
                            <span>{{ $g->name }} @unless ($g->is_active)<span class="badge off">Hidden</span>@endunless</span>
                        </label>
                    @endforeach
                </div>
            @endif
        </fieldset>
    </div>

    <p style="display: flex; gap: 10px;">
        <button class="btn btn-primary" type="submit">Save access</button>
        <a class="btn btn-soft" href="{{ route('clients.index') }}">Cancel</a>
    </p>
</form>
@endsection

@push('scripts')
<script>
    function toggleGames() {
        var all = document.querySelector('input[name="access"][value="all"]').checked;
        var picker = document.getElementById('game-picker');
        // only dimmed (not disabled) so ticked games are kept for later
        picker.style.opacity = all ? .45 : 1;
        picker.style.pointerEvents = all ? 'none' : '';
        picker.setAttribute('aria-hidden', all ? 'true' : 'false');
    }
    toggleGames();
</script>
@endpush
