@extends('layouts.admin')

@section('title', 'API keys')

@section('content')
<div class="page-head">
    <div>
        <h1>API keys</h1>
        <p>One key per app. Apps send it as the <code>X-API-KEY</code> header and only see the games you allow.</p>
    </div>
</div>

<div class="panel">
    <h2>New key</h2>
    <form method="POST" action="{{ route('clients.store') }}">
        @csrf
        <div class="row">
            <div>
                <label for="name">App name</label>
                <input type="text" id="name" name="name" required placeholder="Jazz ESL">
            </div>
            <div>
                <label for="allowed_origins">Allowed websites</label>
                <input type="text" id="allowed_origins" name="allowed_origins" placeholder="https://jazzesl.com.pk, https://www.jazzesl.com.pk">
                <div class="hint">Comma separated. Leave empty for mobile apps and servers.</div>
            </div>
        </div>
        <button class="btn btn-primary" type="submit" style="margin-top: 16px;">Create key</button>
        <span class="hint" style="margin-left: 10px;">New keys can use every game. Limit them with Edit.</span>
    </form>
</div>

@include('partials.date-filter')

<div class="panel">
    @if ($clients->isEmpty())
        <div class="empty-state"><strong>No keys yet</strong>Create one above for each app that loads games.</div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>App</th><th>Key</th><th>Games</th><th class="num">Plays, {{ Str::lower($range['label']) }}</th><th>Status</th><th>Last used</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($clients as $client)
                        <tr>
                            <td>
                                <b>{{ $client->name }}</b>
                                <div class="muted" style="font-size: 12px;">{{ $client->allowed_origins ?: 'Any website' }}</div>
                            </td>
                            <td style="max-width: 280px;">
                                <span class="mono" id="key-{{ $client->id }}">{{ $client->api_key }}</span>
                                <button class="btn btn-soft btn-sm" type="button" style="margin-top: 6px;"
                                        onclick="navigator.clipboard.writeText(document.getElementById('key-{{ $client->id }}').textContent); this.textContent = 'Copied';">Copy</button>
                            </td>
                            <td>
                                @if ($client->all_games)
                                    <span class="badge live">All games</span>
                                @else
                                    <span class="badge warn">{{ $client->games_count }} {{ Str::plural('game', $client->games_count) }}</span>
                                @endif
                            </td>
                            <td class="num">{{ number_format($byClient[$client->id] ?? 0) }}</td>
                            <td>
                                @if ($client->is_active)
                                    <span class="badge live">Active</span>
                                @else
                                    <span class="badge off">Off</span>
                                @endif
                            </td>
                            <td class="muted">{{ $client->last_used_at ? $client->last_used_at->diffForHumans() : 'Never' }}</td>
                            <td class="num" style="white-space: nowrap;">
                                <a class="btn btn-soft btn-sm" href="{{ route('clients.edit', $client) }}">Edit</a>
                                <form class="inline" method="POST" action="{{ route('clients.toggle', $client) }}">
                                    @csrf
                                    <button class="btn btn-soft btn-sm" type="submit">{{ $client->is_active ? 'Turn off' : 'Turn on' }}</button>
                                </form>
                                <form class="inline" method="POST" action="{{ route('clients.regenerate', $client) }}"
                                      onsubmit="return confirm('The old key stops working right away. Make a new key?');">
                                    @csrf
                                    <button class="btn btn-soft btn-sm" type="submit">New key</button>
                                </form>
                                <form class="inline" method="POST" action="{{ route('clients.destroy', $client) }}"
                                      onsubmit="return confirm(@js('Delete the key for ' . $client->name . '?'));">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
