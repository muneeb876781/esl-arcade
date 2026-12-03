<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// A perk / bonus / goal the admin sets up
class RewardRule extends Model
{
    // type => what the admin sees
    const TYPES = [
        'signup'        => 'Sign-up bonus',
        'link_app'      => 'App link bonus',
        'daily_login'   => 'Daily login',
        'streak'        => 'Login streak',
        'play_time'     => 'Play time',
        'match'         => 'Finished match',
        'discovery'     => 'First play of a game',
        'personal_best' => 'Personal best',
        'daily_goal'    => 'Daily goal / mission (claim)',
        'milestone'     => 'Milestone (claim)',
        'boost'         => 'Boost (multiplier)',
    ];

    const METRICS = [
        'matches'          => 'matches',
        'minutes'          => 'minutes played',
        'games'            => 'different games',
        'category_matches' => 'matches in a category',
    ];

    protected $fillable = [
        'type', 'name', 'description', 'amount', 'metric', 'target', 'category', 'every_minutes',
        'multiplier', 'game_id', 'daily_cap', 'days', 'time_from', 'time_to', 'audience',
        'audience_client_id', 'starts_at', 'ends_at', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'amount'     => 'integer',
        'target'     => 'integer',
        'daily_cap'  => 'integer',
        'multiplier' => 'float',
        'is_active'  => 'boolean',
        'starts_at'  => 'datetime',
        'ends_at'    => 'datetime',
    ];

    public function game()
    {
        return $this->belongsTo(Game::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    // goals and milestones are claimed with a button; everything else is paid automatically
    public function needsClaim(): bool
    {
        return in_array($this->type, ['daily_goal', 'milestone'], true);
    }
}
