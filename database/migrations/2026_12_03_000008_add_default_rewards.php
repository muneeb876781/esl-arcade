<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Starter rewards so the economy works right away. Change or switch them off in Admin > Economy.
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('reward_rules')->exists()) {
            return;
        }

        $now = now();
        $rules = [
            ['signup', 'Welcome bonus', 'For creating your account', 50, null, null, null, null],
            ['link_app', 'App linked', 'For linking an app account', 20, null, null, null, null],
            ['daily_login', 'Daily visit', 'For your first visit today', 10, null, null, null, null],
            ['streak', 'Streak bonus', 'Grows each day you come back', 5, null, 7, null, null],
            ['play_time', 'Play time', '1 credit for every 2 minutes played', 1, null, null, 2, 60],
            ['match', 'Match finished', 'For each finished match', 3, null, null, null, 30],
            ['discovery', 'New game', 'First time you play a game', 10, null, null, null, 30],
            ['personal_best', 'New best', 'For beating your best score', 5, null, null, null, 25],
            ['daily_goal', 'Play 5 matches', 'Finish 5 matches today', 25, 'matches', 5, null, null],
            ['daily_goal', 'Play for 20 minutes', 'Play 20 minutes today', 20, 'minutes', 20, null, null],
            ['daily_goal', 'Try 3 different games', 'Play 3 different games today', 20, 'games', 3, null, null],
            ['milestone', '100 matches', 'Finish 100 matches in total', 200, 'matches', 100, null, null],
        ];

        foreach ($rules as $i => [$type, $name, $description, $amount, $metric, $target, $every, $cap]) {
            DB::table('reward_rules')->insert([
                'type'          => $type,
                'name'          => $name,
                'description'   => $description,
                'amount'        => $amount,
                'metric'        => $metric,
                'target'        => $target,
                'every_minutes' => $every,
                'daily_cap'     => $cap,
                'audience'      => 'all',
                'is_active'     => true,
                'sort_order'    => $i,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }
    }

    public function down(): void
    {
        // starter rewards stay; delete them in the admin if needed
    }
};
