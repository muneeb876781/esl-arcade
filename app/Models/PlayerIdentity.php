<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// A player's account in an app (ESL mobile number, ZVL user id...)
class PlayerIdentity extends Model
{
    protected $fillable = ['player_id', 'api_client_id', 'identifier', 'return_url', 'verified_at'];

    protected $casts = ['verified_at' => 'datetime'];

    public function player()
    {
        return $this->belongsTo(Player::class);
    }

    public function client()
    {
        return $this->belongsTo(ApiClient::class, 'api_client_id');
    }
}
