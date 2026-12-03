<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// One match on the game page
class PlaySession extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'token', 'game_id', 'player_id', 'visitor', 'api_client_id', 'active_seconds', 'score',
        'credits', 'preview_credits', 'counted', 'flag', 'started_at', 'last_beat_at', 'ended_at',
    ];

    protected $casts = [
        'active_seconds'  => 'integer',
        'score'           => 'integer',
        'credits'         => 'integer',
        'preview_credits' => 'integer',
        'counted'         => 'boolean',
        'started_at'      => 'datetime',
        'last_beat_at'    => 'datetime',
        'ended_at'        => 'datetime',
    ];

    // the app's arcade the match was played in (null = TNZ Play)
    public function client()
    {
        return $this->belongsTo(ApiClient::class, 'api_client_id');
    }

    public function game()
    {
        return $this->belongsTo(Game::class);
    }

    public function player()
    {
        return $this->belongsTo(Player::class);
    }
}
