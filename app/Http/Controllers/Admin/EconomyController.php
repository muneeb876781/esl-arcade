<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiClient;
use App\Models\Game;
use App\Models\RewardRule;
use App\Services\EconomyService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Admin > Economy: switches + caps, and every perk / bonus / goal
class EconomyController extends Controller
{
    public function __construct(private EconomyService $economy)
    {
    }

    public function index(Request $request)
    {
        $range = $this->dateRange($request, 'today');

        $settings = [];
        foreach (array_keys(EconomyService::DEFAULTS) as $key) {
            $settings[$key] = $this->economy->setting($key);
        }

        return view('economy.index', [
            'settings' => $settings,
            'rules'    => RewardRule::with('game')->orderBy('type')->orderBy('sort_order')->orderBy('id')->get(),
            'stats'    => $this->economy->stats($range['start'], $range['end'], $range['start'] === null),
            'range'    => $range,
        ]);
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'daily_cap'            => 'required|integer|min:0',
            'min_match_seconds'    => 'required|integer|min:0|max:3600',
            'max_matches_per_hour' => 'required|integer|min:1|max:1000',
            'new_player_days'      => 'required|integer|min:1|max:365',
        ]);
        $data['earning_enabled'] = $request->boolean('earning_enabled') ? 1 : 0;
        $data['guest_preview'] = $request->boolean('guest_preview') ? 1 : 0;

        $this->economy->saveSettings($data);

        return back()->with('success', 'Economy settings saved.');
    }

    public function create(Request $request)
    {
        $rule = new RewardRule([
            'type'      => $request->input('type', 'daily_goal'),
            'amount'    => 10,
            'is_active' => true,
            'audience'  => 'all',
        ]);

        return view('economy.rule', $this->formData($rule));
    }

    public function store(Request $request)
    {
        $rule = RewardRule::create($this->validated($request));

        return redirect()->route('economy.index')->with('success', "“{$rule->name}” added.");
    }

    public function edit(RewardRule $rule)
    {
        return view('economy.rule', $this->formData($rule));
    }

    public function update(Request $request, RewardRule $rule)
    {
        $rule->update($this->validated($request));

        return redirect()->route('economy.index')->with('success', "“{$rule->name}” saved.");
    }

    public function toggle(RewardRule $rule)
    {
        $rule->update(['is_active' => !$rule->is_active]);

        return back()->with('success', $rule->is_active ? "“{$rule->name}” is on." : "“{$rule->name}” is off.");
    }

    public function destroy(RewardRule $rule)
    {
        $rule->delete();

        return back()->with('success', 'Rule deleted. Credits already paid stay in wallets.');
    }

    private function formData(RewardRule $rule): array
    {
        return [
            'rule'       => $rule,
            'games'      => Game::orderBy('name')->get(['id', 'name']),
            'clients'    => ApiClient::orderBy('name')->get(['id', 'name']),
            'categories' => Game::whereNotNull('category')->where('category', '!=', '')->distinct()->orderBy('category')->pluck('category'),
        ];
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'type'               => ['required', Rule::in(array_keys(RewardRule::TYPES))],
            'name'               => 'required|string|max:100',
            'description'        => 'nullable|string|max:255',
            'amount'             => 'nullable|integer|min:0|max:1000000',
            'metric'             => ['nullable', Rule::in(array_keys(RewardRule::METRICS))],
            'target'             => 'nullable|integer|min:1|max:100000',
            'category'           => 'nullable|string|max:50',
            'every_minutes'      => 'nullable|integer|min:1|max:600',
            'multiplier'         => 'nullable|numeric|min:1|max:10',
            'game_id'            => 'nullable|integer|exists:games,id',
            'daily_cap'          => 'nullable|integer|min:1',
            'days'               => 'nullable|array',
            'days.*'             => 'integer|between:1,7',
            'time_from'          => 'nullable|date_format:H:i',
            'time_to'            => 'nullable|date_format:H:i',
            'audience'           => 'required|in:all,new,app',
            'audience_client_id' => 'nullable|integer|exists:api_clients,id',
            'starts_at'          => 'nullable|date',
            'ends_at'            => 'nullable|date|after:starts_at',
            'sort_order'         => 'nullable|integer',
        ]);

        // fields each type needs
        $type = $data['type'];
        if (in_array($type, ['daily_goal', 'milestone'], true) && (empty($data['metric']) || empty($data['target']))) {
            abort(back()->withInput()->withErrors(['target' => 'Goals and milestones need “what to count” and a target.']));
        }
        if ($type === 'play_time' && empty($data['every_minutes'])) {
            abort(back()->withInput()->withErrors(['every_minutes' => 'Set how many minutes earn the credits.']));
        }
        if ($type === 'boost' && empty($data['multiplier'])) {
            abort(back()->withInput()->withErrors(['multiplier' => 'Set the multiplier, e.g. 2 for double credits.']));
        }

        $data['amount'] = $data['amount'] ?? 0;
        $data['days'] = !empty($data['days']) ? implode(',', array_unique($data['days'])) : null;
        $data['time_from'] = !empty($data['time_from']) ? $data['time_from'] . ':00' : null;
        $data['time_to'] = !empty($data['time_to']) ? $data['time_to'] . ':59' : null;
        $data['audience_client_id'] = $data['audience'] === 'app' ? ($data['audience_client_id'] ?? null) : null;
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
