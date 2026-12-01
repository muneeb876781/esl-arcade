<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GameLike extends Model
{
    protected $fillable = [
        'game_id',
        'visitor_id',
        'api_client_id',
        'ip',
    ];

    public function game()
    {
        return $this->belongsTo(Game::class);
    }
}
