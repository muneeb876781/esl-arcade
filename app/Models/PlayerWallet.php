<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// A player's credits for one app. app_id 0 = the TNZ Play wallet (players who came directly).
class PlayerWallet extends Model
{
    protected $fillable = [
        'player_id', 'app_id', 'credits', 'lifetime_earned', 'lifetime_converted', 'last_active_on', 'streak_days',
    ];

    protected $casts = [
        'app_id'             => 'integer',
        'credits'            => 'integer',
        'lifetime_earned'    => 'integer',
        'lifetime_converted' => 'integer',
        'streak_days'        => 'integer',
        'last_active_on'     => 'date',
    ];

    public function player()
    {
        return $this->belongsTo(Player::class);
    }

    public function client()
    {
        return $this->belongsTo(ApiClient::class, 'app_id');
    }

    // "ESL" / "Z VictoryLeague" / the site name for the TNZ wallet
    public function label(): string
    {
        return $this->app_id ? ($this->client?->name ?? 'App #' . $this->app_id) : config('gamehub.brand_title');
    }
}
