<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// One credit movement in a player's wallet (the ledger)
class CreditTransaction extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [
        'player_id', 'app_id', 'type', 'amount', 'balance_after', 'reward_rule_id',
        'play_session_id', 'conversion_id', 'admin_id', 'note',
    ];

    protected $casts = ['amount' => 'integer', 'balance_after' => 'integer', 'app_id' => 'integer'];

    public function player()
    {
        return $this->belongsTo(Player::class);
    }
}
