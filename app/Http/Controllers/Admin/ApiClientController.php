<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiClient;
use App\Models\Game;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ApiClientController extends Controller
{
    public function index()
    {
        $clients  = ApiClient::withCount('games')->orderBy('name')->get();
        $byClient = app(\App\Services\GameService::class)->playsByClient(7);

        return view('clients.index', compact('clients', 'byClient'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'            => 'required|string|max:100',
            'allowed_origins' => 'nullable|string|max:2000',
        ]);

        ApiClient::create([
            'name'            => $data['name'],
            'allowed_origins' => $data['allowed_origins'] ?? null,
            'api_key'         => Str::random(48),
            'is_active'       => true,
        ]);

        return back()->with('success', 'API client created.');
    }

    public function edit(ApiClient $client)
    {
        $games   = Game::orderBy('name')->get();
        $allowed = $client->games()->pluck('games.id')->all();

        return view('clients.edit', compact('client', 'games', 'allowed'));
    }

    public function update(Request $request, ApiClient $client)
    {
        $data = $request->validate([
            'name'            => 'required|string|max:100',
            'allowed_origins' => 'nullable|string|max:2000',
            'access'          => 'required|in:all,selected',
            'game_ids'        => 'nullable|array',
            'game_ids.*'      => 'integer|exists:games,id',
        ]);

        $client->name            = $data['name'];
        $client->allowed_origins = $data['allowed_origins'] ?? null;
        $client->all_games       = $data['access'] === 'all';
        $client->save();

        // selected games are kept even when "all" is on, so switching back is easy
        $client->games()->sync($data['game_ids'] ?? []);

        return redirect()->route('clients.index')->with('success', "{$client->name} updated.");
    }

    public function toggle(ApiClient $client)
    {
        $client->is_active = !$client->is_active;
        $client->save();

        return back()->with('success', $client->is_active ? 'Client enabled.' : 'Client disabled.');
    }

    public function regenerate(ApiClient $client)
    {
        $client->api_key = Str::random(48);
        $client->save();

        return back()->with('success', 'New key generated. Update it in the app, the old key stopped working.');
    }

    public function destroy(ApiClient $client)
    {
        $client->delete();

        return back()->with('success', 'API client deleted.');
    }
}
