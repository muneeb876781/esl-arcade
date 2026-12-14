<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiClient;
use App\Models\Game;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class ApiClientController extends Controller
{
    public function index(Request $request)
    {
        $range    = $this->dateRange($request, '7d');
        $clients  = ApiClient::withCount('games')->orderBy('name')->get();
        $byClient = app(\App\Services\GameService::class)->playsByClientBetween($range['from'], $range['to']);

        return view('clients.index', compact('clients', 'byClient', 'range'));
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
            'api_fields'      => 'nullable|array',
            'api_fields.*'    => ['string', Rule::in(array_keys(ApiClient::API_FIELDS))],
            // app integration: players, sign in, conversions
            'identifier_label'   => 'required|string|max:60',
            'identifier_type'    => 'required|in:msisdn,text',
            'identifier_pattern' => 'nullable|string|max:150',
            'app_url'            => 'nullable|url|max:255',
            'otp_send_url'       => 'nullable|url|max:255',
            'otp_verify_url'     => 'nullable|url|max:255',
            'credit_url'         => 'nullable|url|max:255',
            'app_secret'         => 'nullable|string|min:16|max:80',
            'coin_name'          => 'required|string|max:40',
            'rate_credits'       => 'required|integer|min:1|max:1000000',
            'rate_coins'         => 'required|integer|min:1|max:1000000',
            'min_credits'        => 'required|integer|min:1',
            'max_credits_day'    => 'nullable|integer|min:1',
            'signup_url'         => ['nullable', 'url', 'max:500', 'regex:#^https?://#i'],
            'guest_mode'         => 'required|in:free,timed,gate',
            'etx_web_key'        => 'nullable|string|max:100',
            'etx_server_key'     => 'nullable|string|max:200',
            'guest_minutes'      => 'required_if:guest_mode,timed|nullable|integer|min:1|max:600',
            // the app's own arcade
            'arcade_name'     => 'nullable|string|max:60',
            'arcade_host'     => ['nullable', 'string', 'max:150', 'regex:/^[a-z0-9.-]+$/i', Rule::unique('api_clients', 'arcade_host')->ignore($client->id)],
            'arcade_logo'     => 'nullable|file|max:2048',
            'theme_mode'      => 'required|in:light,dark',
            'theme_accent'    => ['nullable', 'regex:/^#[0-9a-f]{6}$/i'],
            'theme_on_accent' => ['nullable', 'regex:/^#[0-9a-f]{6}$/i'],
            'theme_highlight' => ['nullable', 'regex:/^#[0-9a-f]{6}$/i'],
            'theme_bg'        => ['nullable', 'regex:/^#[0-9a-f]{6}$/i'],
            'theme_card'      => ['nullable', 'regex:/^#[0-9a-f]{6}$/i'],
            'theme_header'    => ['nullable', 'regex:/^#[0-9a-f]{6}$/i'],
            'theme_header_text' => ['nullable', 'regex:/^#[0-9a-f]{6}$/i'],
            'theme_font'      => ['nullable', Rule::in(array_keys(ApiClient::FONTS))],
        ], [
            'arcade_host.regex' => 'Enter just the address, like games.jazzesl.com.pk (no https://, no slashes).',
        ]);

        if (!empty($data['identifier_pattern']) && @preg_match('/' . str_replace('/', '\/', $data['identifier_pattern']) . '/', '') === false) {
            return back()->withInput()->withErrors(['identifier_pattern' => 'That pattern isn’t a valid regular expression.']);
        }

        $client->name            = $data['name'];
        $client->allowed_origins = $data['allowed_origins'] ?? null;
        $client->all_games       = $data['access'] === 'all';
        // game fields the games API sends to this app; all ticked = null (new fields are sent too)
        $fields = array_values(array_intersect(array_keys(ApiClient::API_FIELDS), $data['api_fields'] ?? []));
        $client->api_fields = count($fields) === count(ApiClient::API_FIELDS) ? null : $fields;

        $client->identifier_label   = $data['identifier_label'];
        $client->identifier_type    = $data['identifier_type'];
        $client->identifier_pattern = $data['identifier_pattern'] ?? null;
        $client->app_url            = $data['app_url'] ?? null;
        $client->otp_send_url       = $data['otp_send_url'] ?? null;
        $client->otp_verify_url     = $data['otp_verify_url'] ?? null;
        $client->credit_url         = $data['credit_url'] ?? null;
        if (!empty($data['app_secret'])) {
            $client->app_secret = $data['app_secret'];   // empty field = keep the current secret
        }
        $client->handoff_enabled = $request->boolean('handoff_enabled');
        $client->login_enabled   = $request->boolean('login_enabled');
        $client->convert_enabled = $request->boolean('convert_enabled');
        $client->otp_on_convert  = $request->boolean('otp_on_convert');
        $client->session_only    = $request->boolean('session_only');
        $client->signup_url      = $data['signup_url'] ?? null;
        $client->guest_mode      = $data['guest_mode'];
        $client->guest_minutes   = (int) ($data['guest_minutes'] ?? $client->guest_minutes ?? 5);
        // EngageTrax: empty website key = use TNZ Play's keys; empty server key field = keep the saved one
        $client->etx_web_key = $data['etx_web_key'] ?? null;
        if (!$client->etx_web_key) {
            $client->etx_server_key = null;
        } elseif (!empty($data['etx_server_key'])) {
            $client->etx_server_key = $data['etx_server_key'];
        }
        $client->coin_name       = $data['coin_name'];
        $client->rate_credits    = $data['rate_credits'];
        $client->rate_coins      = $data['rate_coins'];
        $client->min_credits     = $data['min_credits'];
        $client->max_credits_day = $data['max_credits_day'] ?? null;

        $client->arcade_name = $data['arcade_name'] ?? null;
        $client->arcade_host = !empty($data['arcade_host']) ? strtolower($data['arcade_host']) : null;
        foreach (['theme_mode', 'theme_accent', 'theme_on_accent', 'theme_highlight', 'theme_bg', 'theme_card', 'theme_header', 'theme_header_text', 'theme_font'] as $field) {
            $client->$field = !empty($data[$field]) ? strtolower($data[$field]) : null;
        }
        $client->theme_mode = $data['theme_mode'];
        $client->theme_font = $data['theme_font'] ?? null;   // keep the font name's capitals
        $client->theme_caps = $request->boolean('theme_caps');

        if ($request->hasFile('arcade_logo')) {
            $games = app(\App\Services\GameService::class);
            if (!in_array($games->imageType($request->file('arcade_logo')), ['png', 'jpg', 'webp', 'svg', 'gif'], true)) {
                return back()->withInput()->withErrors(['arcade_logo' => 'The logo must be a PNG, JPG, WebP, SVG or GIF.']);
            }
            $client->arcade_logo = $games->storeImage($request->file('arcade_logo'), 'logos');
        } elseif ($request->boolean('remove_logo')) {
            $client->arcade_logo = null;
        }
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
