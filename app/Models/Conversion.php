<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Credits turned into an app's coins
class Conversion extends Model
{
    protected $fillable = [
        'player_id', 'api_client_id', 'wallet_app_id', 'identifier', 'credits', 'coins', 'rate_credits',
        'rate_coins', 'status', 'attempts', 'response', 'completed_at',
    ];

    protected $casts = [
        'credits'      => 'integer',
        'coins'        => 'integer',
        'completed_at' => 'datetime',
    ];

    public function player()
    {
        return $this->belongsTo(Player::class);
    }

    public function client()
    {
        return $this->belongsTo(ApiClient::class, 'api_client_id');
    }
}
