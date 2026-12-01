<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiClient extends Model
{
    protected $fillable = [
        'name',
        'api_key',
        'allowed_origins',
        'all_games',
        'is_active',
        'last_used_at',
    ];

    protected $casts = [
        'is_active'    => 'boolean',
        'all_games'    => 'boolean',
        'last_used_at' => 'datetime',
    ];

    // Games this key may use (only checked when all_games = false)
    public function games()
    {
        return $this->belongsToMany(Game::class, 'api_client_game');
    }

    public function canAccess(Game $game): bool
    {
        return $this->all_games || $this->games()->where('games.id', $game->id)->exists();
    }

    // "https://a.pk, https://b.pk" -> ['https://a.pk', 'https://b.pk']
    public function originList(): array
    {
        return array_values(array_filter(array_map(
            fn ($o) => rtrim(trim($o), '/'),
            explode(',', (string) $this->allowed_origins)
        )));
    }
}
