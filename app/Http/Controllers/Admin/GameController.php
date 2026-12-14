<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\GameVersion;
use App\Services\GameService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class GameController extends Controller
{
    public function __construct(private GameService $games)
    {
    }

    public function index(Request $request)
    {
        $range = $this->dateRange($request, '7d');
        $games = Game::with('versions')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
        $rangePlays = $this->games->playsByGameBetween($range['from'], $range['to']);   // [game_id => plays]

        return view('games.index', compact('games', 'range', 'rangePlays'));
    }

    public function create()
    {
        return view('games.create');
    }

    public function store(Request $request)
    {
        // slug from input or name: "Eon Dash" -> "eon-dash"
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('name'))]);

        $maxKb = $this->maxZipKb($request);

        $data = $request->validate([
            'name'        => 'required|string|max:150',
            'slug'        => ['required', 'alpha_dash', 'max:100', Rule::unique('games', 'slug'), Rule::notIn(config('gamehub.reserved_slugs'))],
            'description' => 'nullable|string|max:2000',
            'category'    => 'nullable|string|max:50',
            'orientation' => 'required|in:portrait,landscape',
            'sort_order'  => 'nullable|integer',
            'is_featured' => 'nullable|boolean',
            'thumbnail'   => ['nullable', 'file', 'max:2048', $this->imageRule()],
            'banner'      => ['nullable', 'file', 'max:4096', $this->imageRule()],
            'zip'         => ['required', 'file', "max:{$maxKb}", $this->gameFileRule()],
            'engine'      => 'required|in:html5,unity',
            'notes'       => 'nullable|string|max:255',
        ]);

        $game = Game::create([
            'slug'        => $data['slug'],
            'name'        => $data['name'],
            'description' => $data['description'] ?? null,
            'category'    => $data['category'] ?? null,
            'orientation' => $data['orientation'],
            'sort_order'  => $data['sort_order'] ?? 0,
            'is_active'   => true,
            'is_featured' => $request->boolean('is_featured'),
            'thumbnail'   => $request->hasFile('thumbnail') ? $this->games->storeImage($request->file('thumbnail'), 'thumbs') : null,
            'banner'      => $request->hasFile('banner') ? $this->games->storeImage($request->file('banner'), 'banners') : null,
        ]);

        try {
            $this->games->uploadVersion($game, $request->file('zip'), auth()->id(), $data['notes'] ?? 'First upload', $data['engine']);
        } catch (\Throwable $e) {
            $this->games->deleteGameFiles($game);
            $game->delete();

            return back()->withInput()->withErrors(['zip' => $e->getMessage()]);
        }

        return redirect()->route('games.show', $game)->with('success', 'Game uploaded and live.');
    }

    public function show(Request $request, Game $game)
    {
        $game->load(['versions' => fn ($q) => $q->orderByDesc('version'), 'versions.uploader']);

        $live = $game->liveVersion();

        $range = $this->dateRange($request, '30d');
        $chart = $this->games->playsChart($range['from'], $range['to'], $game->id);

        return view('games.show', [
            'game'       => $game,
            'live'       => $live,
            'range'      => $range,
            'chart'      => $chart,
            'rangePlays' => array_sum(array_column($chart, 'plays')),
            'byClient'   => $this->games->playsByClientBetween($range['from'], $range['to'], $game->id),
            'clients'    => \App\Models\ApiClient::orderBy('name')->get(),
            'previewUrl' => $live ? route('games.preview', ['game' => $game, 'version' => $live]) : null,
        ]);
    }

    // Admin-only: play ANY version (even hidden games / old versions)
    public function preview(Game $game, GameVersion $version)
    {
        return response($this->games->renderHtml($game, $version), 200, [
            'Content-Type'  => 'text/html; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function edit(Game $game)
    {
        return view('games.edit', compact('game'));
    }

    public function update(Request $request, Game $game)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:150',
            'description' => 'nullable|string|max:2000',
            'category'    => 'nullable|string|max:50',
            'orientation' => 'required|in:portrait,landscape',
            'sort_order'  => 'nullable|integer',
            'is_featured' => 'nullable|boolean',
            'thumbnail'   => ['nullable', 'file', 'max:2048', $this->imageRule()],
            'banner'      => ['nullable', 'file', 'max:4096', $this->imageRule()],
            'min_seconds' => 'nullable|integer|min:0|max:3600',
        ]);

        $game->is_featured = $request->boolean('is_featured');
        // credits
        $game->earning_enabled = $request->boolean('earning_enabled');
        $game->lower_is_better = $request->boolean('lower_is_better');
        $game->min_seconds     = $data['min_seconds'] ?? null;
        $game->name        = $data['name'];
        $game->description = $data['description'] ?? null;
        $game->category    = $data['category'] ?? null;
        $game->orientation = $data['orientation'];
        $game->sort_order  = $data['sort_order'] ?? 0;

        if ($request->hasFile('thumbnail')) {
            if ($game->thumbnail) {
                Storage::disk('public')->delete($game->thumbnail);
            }
            $game->thumbnail = $this->games->storeImage($request->file('thumbnail'), 'thumbs');
        }

        if ($request->hasFile('banner')) {
            if ($game->banner) {
                Storage::disk('public')->delete($game->banner);
            }
            $game->banner = $this->games->storeImage($request->file('banner'), 'banners');
        }

        $game->save();

        return redirect()->route('games.show', $game)->with('success', 'Game details updated.');
    }

    public function toggle(Game $game)
    {
        $game->is_active = !$game->is_active;
        $game->save();

        return back()->with('success', $game->is_active ? 'Game is now active.' : 'Game is now hidden from the API.');
    }

    public function destroy(Game $game)
    {
        $this->games->deleteGameFiles($game);
        $game->delete();

        return redirect()->route('games.index')->with('success', 'Game deleted.');
    }

    public function uploadVersion(Request $request, Game $game)
    {
        $maxKb = $this->maxZipKb($request);

        $data = $request->validate([
            'zip'    => ['required', 'file', "max:{$maxKb}", $this->gameFileRule()],
            'engine' => 'required|in:html5,unity',
            'notes'  => 'nullable|string|max:255',
        ]);

        try {
            $version = $this->games->uploadVersion($game, $request->file('zip'), auth()->id(), $data['notes'] ?? null, $data['engine']);
        } catch (\Throwable $e) {
            return back()->withErrors(['zip' => $e->getMessage()]);
        }

        return back()->with('success', "Version v{$version->version} uploaded and live.");
    }

    public function rollback(Game $game, GameVersion $version)
    {
        $game->current_version = $version->version;
        $game->save();

        return back()->with('success', "v{$version->version} is live now.");
    }

    // Validation rule: must really be PNG, JPG, GIF, WebP, AVIF, SVG or BMP (checked by content)
    private function imageRule(): \Closure
    {
        return function ($attribute, $value, $fail) {
            if (!$this->games->imageType($value)) {
                $fail("The {$attribute} must be a PNG, JPG, GIF, WebP, AVIF, SVG or BMP image.");
            }
        };
    }

    // the game file: a .zip, or one .html/.htm file
    private function gameFileRule()
    {
        return function ($attribute, $value, $fail) {
            $ext = strtolower($value->getClientOriginalExtension());
            if (!in_array($ext, ['zip', 'html', 'htm'], true)) {
                $fail('Upload a .zip, or a single .html file.');
            }
        };
    }

    // Unity builds may be bigger
    private function maxZipKb(Request $request): int
    {
        $mb = $request->input('engine') === 'unity'
            ? config('gamehub.unity_max_zip_mb')
            : config('gamehub.max_zip_mb');

        return $mb * 1024;
    }
}
