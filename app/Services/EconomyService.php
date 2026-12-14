<?php

namespace App\Services;

use App\Models\ApiClient;
use App\Models\Conversion;
use App\Models\CreditTransaction;
use App\Models\Game;
use App\Models\OtpRequest;
use App\Models\PlaySession;
use App\Models\Player;
use App\Models\PlayerIdentity;
use App\Models\PlayerWallet;
use App\Models\RewardRule;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/*
| Everything about credits:
|   wallets: one per app (app_id = api_clients.id, 0 = TNZ Play). Players from ESL earn into
|   their ESL wallet, which only converts to ESL coins. Every change is a DB transaction with
|   the wallet row locked.
|   daily caps, reward rules, play sessions, goals + nudges,
|   calls to apps (OTP, credit coins) and conversions.
*/
class EconomyService
{
    // default values for economy_settings (admin > Economy can change them)
    const DEFAULTS = [
        'earning_enabled'      => '1',   // master switch for all earning
        'daily_cap'            => '200', // most credits a player can earn per day, 0 = no cap
        'min_match_seconds'    => '20',  // a match shorter than this doesn't count (game can override)
        'max_matches_per_hour' => '30',  // more finished matches than this in an hour = no credits
        'guest_preview'        => '1',   // show guests what they would have earned
        'new_player_days'      => '7',   // "new players" audience for rules
    ];

    // credit types that count as earning (for the daily cap and lifetime_earned)
    const EARN_TYPES = ['earn', 'bonus', 'claim'];

    private static ?array $settings = null;

    // ---------- settings ----------

    public function setting(string $key): string
    {
        if (self::$settings === null) {
            self::$settings = self::DEFAULTS;
            foreach (DB::table('economy_settings')->get() as $row) {
                self::$settings[$row->key] = (string) $row->value;
            }
        }

        return self::$settings[$key] ?? '';
    }

    public function saveSettings(array $values): void
    {
        foreach ($values as $key => $value) {
            if (!array_key_exists($key, self::DEFAULTS)) {
                continue;
            }
            DB::table('economy_settings')->updateOrInsert(
                ['key' => $key],
                ['value' => (string) $value, 'updated_at' => now(), 'created_at' => now()]
            );
        }
        self::$settings = null;
    }

    // ---------- days (reset at midnight in the economy timezone, Pakistan by default) ----------

    public function now(): Carbon
    {
        return Carbon::now(config('gamehub.economy_timezone', 'Asia/Karachi'));
    }

    public function today(): string
    {
        return $this->now()->toDateString();
    }

    // start of today as an app-timezone time, for "created_at >= ..." queries
    public function dayStart(): Carbon
    {
        return $this->now()->startOfDay()->setTimezone(config('app.timezone'));
    }

    // ---------- wallet ----------

    // Add (or remove, with a negative amount) credits. Returns what was actually added.
    // $capped: earnings respect the daily cap; admin changes, refunds and conversions don't.
    public function give(PlayerWallet $wallet, int $amount, string $type, string $note, array $extra = [], bool $capped = true): int
    {
        if ($amount === 0) {
            return 0;
        }

        $txId = null;
        $given = DB::transaction(function () use ($wallet, $amount, $type, $note, $extra, $capped, &$txId) {
            $row = PlayerWallet::whereKey($wallet->id)->lockForUpdate()->first();

            if ($amount > 0 && $capped) {
                $amount = min($amount, $this->capLeft($row));
                if ($amount <= 0) {
                    return 0;
                }
            }
            if ($amount < 0 && $row->credits + $amount < 0) {
                return 0;   // never below zero
            }

            $row->credits += $amount;
            if ($amount > 0 && in_array($type, self::EARN_TYPES, true)) {
                $row->lifetime_earned += $amount;
            }
            if ($type === 'convert') {
                $row->lifetime_converted += -$amount;
            }
            if ($type === 'refund') {
                $row->lifetime_converted = max(0, $row->lifetime_converted - $amount);
            }
            $row->save();

            $txId = CreditTransaction::create(array_merge($extra, [
                'player_id'     => $row->player_id,
                'app_id'        => $row->app_id,
                'type'          => $type,
                'amount'        => $amount,
                'balance_after' => $row->credits,
                'note'          => Str::limit($note, 250),
            ]))->id;

            $wallet->credits = $row->credits;
            $wallet->lifetime_earned = $row->lifetime_earned;
            $wallet->lifetime_converted = $row->lifetime_converted;

            return $amount;
        });

        // EngageTrax: credits earned (play, bonuses, goals, guest play kept)
        if ($given > 0 && in_array($type, self::EARN_TYPES, true) && $wallet->player) {
            app(EngageTraxService::class)->track($wallet->player, (int) $wallet->app_id, 'credits_earned', [
                'credits' => $given,
                'source'  => $type,
                'reason'  => Str::limit($note, 100),
                'balance' => (int) $wallet->credits,
            ], 'tx_' . $txId);
        }

        return $given;
    }

    // the player's wallet for an app (0 = TNZ Play); made the first time it's needed
    public function wallet(Player $player, int $appId = 0): PlayerWallet
    {
        $wallet = PlayerWallet::where('player_id', $player->id)->where('app_id', $appId)->first();
        if ($wallet) {
            return $wallet;
        }

        DB::table('player_wallets')->insertOrIgnore([
            'player_id'  => $player->id,
            'app_id'     => $appId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return PlayerWallet::where('player_id', $player->id)->where('app_id', $appId)->first();
    }

    // balance without making a wallet (for the header)
    public function balance(Player $player, int $appId = 0): int
    {
        return (int) PlayerWallet::where('player_id', $player->id)->where('app_id', $appId)->value('credits');
    }

    public function earnedToday(PlayerWallet $wallet): int
    {
        return (int) CreditTransaction::where('player_id', $wallet->player_id)
            ->where('app_id', $wallet->app_id)
            ->whereIn('type', self::EARN_TYPES)
            ->where('amount', '>', 0)
            ->where('created_at', '>=', $this->dayStart())
            ->sum('amount');
    }

    public function dailyCap(): int
    {
        return (int) $this->setting('daily_cap');   // 0 = no cap
    }

    public function capLeft(PlayerWallet $wallet): int
    {
        $cap = $this->dailyCap();

        return $cap > 0 ? max(0, $cap - $this->earnedToday($wallet)) : PHP_INT_MAX;
    }

    // credits a rule has paid this player today (for a rule's own daily cap)
    private function ruleEarnedToday(PlayerWallet $wallet, RewardRule $rule): int
    {
        return (int) CreditTransaction::where('player_id', $wallet->player_id)
            ->where('app_id', $wallet->app_id)
            ->where('reward_rule_id', $rule->id)
            ->where('created_at', '>=', $this->dayStart())
            ->sum('amount');
    }

    // give a rule's credits, keeping the rule's own daily cap
    private function giveForRule(PlayerWallet $wallet, RewardRule $rule, int $amount, string $type, array $extra = []): int
    {
        if ($rule->daily_cap) {
            $amount = min($amount, max(0, $rule->daily_cap - $this->ruleEarnedToday($wallet, $rule)));
        }

        // one-time rewards (sign-up, app link, milestones) are paid in full even past the daily cap
        $capped = !in_array($rule->type, ['signup', 'link_app', 'milestone'], true);

        return $this->give($wallet, $amount, $type, $rule->name, array_merge(['reward_rule_id' => $rule->id], $extra), $capped);
    }

    // pay a rule once per period (signup "once", daily login "2026-12-03", discovery "game:7"...)
    private function giveOnce(PlayerWallet $wallet, RewardRule $rule, string $period, int $amount, string $type = 'bonus', array $extra = []): int
    {
        $key = ['player_id' => $wallet->player_id, 'app_id' => $wallet->app_id, 'reward_rule_id' => $rule->id, 'period' => $period];

        $isNew = DB::table('reward_claims')->insertOrIgnore($key + ['credits' => 0, 'created_at' => now()]);
        if (!$isNew) {
            return 0;   // already paid for this period
        }

        $paid = $this->giveForRule($wallet, $rule, $amount, $type, $extra);

        // nothing paid (daily cap reached): forget the claim so it can be paid another time
        if ($paid <= 0) {
            DB::table('reward_claims')->where($key)->delete();

            return 0;
        }

        DB::table('reward_claims')->where($key)->update(['credits' => $paid]);

        return $paid;
    }

    public function adminAdjust(PlayerWallet $wallet, int $amount, string $reason, int $adminId): int
    {
        return $this->give($wallet, $amount, 'admin', $reason, ['admin_id' => $adminId], false);
    }

    // ---------- rules ----------

    // active rules of a type that apply to this player right now
    public function rules(string $type, ?Player $player = null, ?Game $game = null, int $appId = 0)
    {
        $now = now();

        return RewardRule::where('type', $type)
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->filter(fn ($rule) => $this->ruleApplies($rule, $player, $game, $appId));
    }

    private function ruleApplies(RewardRule $rule, ?Player $player, ?Game $game, int $appId): bool
    {
        if ($player && $rule->audience === 'new') {
            $days = (int) $this->setting('new_player_days');
            if ($player->created_at && $player->created_at->lt(now()->subDays($days))) {
                return false;
            }
        }
        // "players from one app" = playing in that app's arcade (its wallet)
        if ($rule->audience === 'app' && $rule->audience_client_id && $rule->audience_client_id !== $appId) {
            return false;
        }

        // boosts: one game, some weekdays, a time window
        if ($rule->type === 'boost') {
            if ($rule->game_id && (!$game || $game->id !== $rule->game_id)) {
                return false;
            }
            $local = $this->now();
            if ($rule->days && !in_array((string) $local->dayOfWeekIso, explode(',', $rule->days), true)) {
                return false;
            }
            if ($rule->time_from && $rule->time_to) {
                $time = $local->format('H:i:s');
                if ($time < $rule->time_from || $time > $rule->time_to) {
                    return false;
                }
            }
        }

        return true;
    }

    // all active boosts multiplied together (x2 and x1.5 = x3)
    private function boost(?Player $player, Game $game, int $appId): float
    {
        $factor = 1.0;
        foreach ($this->rules('boost', $player, $game, $appId) as $rule) {
            $factor *= max(1, (float) $rule->multiplier);
        }

        return $factor;
    }

    // ---------- players ----------

    // $identity = [ApiClient, identifier]: a player made by an app is linked first, so the sign-up bonus
    // (and its EngageTrax event) already belongs to their app account
    public function createPlayer(array $attributes, int $appId = 0, ?array $identity = null): Player
    {
        $player = Player::create($attributes + ['status' => 'active']);
        if ($identity) {
            $this->linkIdentity($player, $identity[0], $identity[1], $appId, false);
        }
        $wallet = $this->wallet($player, $appId);

        foreach ($this->rules('signup', $player, null, $appId) as $rule) {
            $this->giveOnce($wallet, $rule, 'once', $rule->amount);
        }

        return $player;
    }

    // daily login + streak; safe to call on every page (does nothing after the first time each day)
    public function checkIn(Player $player, int $appId = 0): array
    {
        $today = $this->today();

        if (!$player->last_seen_at || $player->last_seen_at->lt(now()->subMinutes(5))) {
            $player->last_seen_at = now();
            $player->save();
        }

        $wallet = $this->wallet($player, $appId);
        if ($wallet->last_active_on && $wallet->last_active_on->toDateString() === $today) {
            return [];
        }

        $yesterday = $this->now()->subDay()->toDateString();
        $wallet->streak_days = ($wallet->last_active_on && $wallet->last_active_on->toDateString() === $yesterday)
            ? $wallet->streak_days + 1
            : 1;
        $wallet->last_active_on = $today;
        $wallet->save();

        if (!$player->isActive() || !$this->setting('earning_enabled')) {
            return [];
        }

        $awards = [];
        foreach ($this->rules('daily_login', $player, null, $appId) as $rule) {
            if ($paid = $this->giveOnce($wallet, $rule, $today, $rule->amount)) {
                $awards[] = ['label' => $rule->name, 'credits' => $paid];
            }
        }
        foreach ($this->rules('streak', $player, null, $appId) as $rule) {
            $days = $rule->target ? min($wallet->streak_days, $rule->target) : $wallet->streak_days;
            if ($paid = $this->giveOnce($wallet, $rule, $today, $rule->amount * $days)) {
                $awards[] = ['label' => $rule->name . ' (day ' . $wallet->streak_days . ')', 'credits' => $paid];
            }
        }

        return $awards;
    }

    // ---------- app identities ----------

    // one format per number, so the same person is never two accounts.
    // msisdn apps (ESL, ZVL): 0300 123 4567 / +92 300 1234567 / 3001234567 -> 923001234567
    public function cleanIdentifier(ApiClient $client, string $identifier): ?string
    {
        if ($client->identifier_type !== 'text') {
            $digits = preg_replace('/\D+/', '', $identifier);
            if (str_starts_with($digits, '0092')) {
                $digits = substr($digits, 2);
            } elseif (str_starts_with($digits, '03') && strlen($digits) === 11) {
                $digits = '92' . substr($digits, 1);
            } elseif (str_starts_with($digits, '3') && strlen($digits) === 10) {
                $digits = '92' . $digits;
            }
            if (!preg_match('/^923\d{9}$/', $digits)) {
                return null;
            }
            $identifier = $digits;
        }

        // other ids: as typed, without spaces, dashes and brackets
        $identifier = preg_replace('/[\s\-()]+/', '', trim($identifier));
        if ($identifier === '' || mb_strlen($identifier) > 150) {
            return null;
        }
        if ($client->identifier_pattern && !@preg_match('/' . str_replace('/', '\/', $client->identifier_pattern) . '/', $identifier)) {
            return null;
        }

        return $identifier;
    }

    // player for an app identity; creates one the first time. Returns [player, created]
    public function playerForIdentity(ApiClient $client, string $identifier, ?string $name = null): array
    {
        $identity = PlayerIdentity::where('api_client_id', $client->id)->where('identifier', $identifier)->first();
        if ($identity) {
            $identity->update(['verified_at' => now()]);

            return [$identity->player, false];
        }

        // a new player from this app: sign-up bonus goes into their wallet for this app
        $player = $this->createPlayer(['name' => $name ? Str::limit($name, 100, '') : null], $client->id, [$client, $identifier]);

        return [$player, true];
    }

    // link an app account to a player. Returns an error message, or null when done.
    // $appId = the wallet that gets the "app linked" bonus; $bonus = false for players made by the app itself
    public function linkIdentity(Player $player, ApiClient $client, string $identifier, int $appId = 0, bool $bonus = true): ?string
    {
        $taken = PlayerIdentity::where('api_client_id', $client->id)->where('identifier', $identifier)->first();
        if ($taken && $taken->player_id !== $player->id) {
            return "This {$client->name} account is linked to another " . config('gamehub.brand_title') . " account. Sign in with {$client->name} to use it.";
        }

        $mine = PlayerIdentity::where('player_id', $player->id)->where('api_client_id', $client->id)->first();
        if ($mine && $mine->identifier !== $identifier) {
            return "Your account is already linked to a different {$client->name} account.";
        }

        if (!$mine) {
            PlayerIdentity::create([
                'player_id'     => $player->id,
                'api_client_id' => $client->id,
                'identifier'    => $identifier,
                'verified_at'   => now(),
            ]);
            if ($bonus) {
                $wallet = $this->wallet($player, $appId);
                foreach ($this->rules('link_app', $player, null, $appId) as $rule) {
                    $this->giveOnce($wallet, $rule, 'app:' . $client->id, $rule->amount);
                }
            }
        }

        $player->unsetRelation('identities');

        return null;
    }

    // ---------- play sessions ----------

    public function minSeconds(Game $game): int
    {
        return $game->min_seconds ?: (int) $this->setting('min_match_seconds');
    }

    public function startSession(Game $game, ?Player $player, string $visitor, ?int $clientId): PlaySession
    {
        return PlaySession::create([
            'token'         => Str::random(40),
            'game_id'       => $game->id,
            'player_id'     => $player?->id,
            'visitor'       => $player ? null : $visitor,
            'api_client_id' => $clientId,
            'started_at'    => now(),
            'last_beat_at'  => now(),
        ]);
    }

    // heartbeat while the game is visible; at most 30s counted per beat (beats come every ~15s)
    public function beat(PlaySession $session): void
    {
        if ($session->ended_at) {
            return;
        }
        $gap = $session->last_beat_at ? $session->last_beat_at->diffInSeconds(now()) : 0;
        if ($gap < 5) {
            return;   // too soon, ignore
        }
        $session->active_seconds += min($gap, 30);
        $session->last_beat_at = now();
        $session->save();
    }

    // end a match: count it, pay credits (players) or work out the preview (guests)
    public function endSession(PlaySession $session, $score): array
    {
        if ($session->ended_at) {
            return ['credits' => 0, 'awards' => [], 'preview' => 0];
        }

        $gap = $session->last_beat_at ? $session->last_beat_at->diffInSeconds(now()) : 0;
        $session->active_seconds += min($gap, 30);
        $session->ended_at = now();
        $session->score = is_numeric($score) ? (int) round((float) $score) : null;
        $session->counted = $session->active_seconds >= $this->minSeconds($session->game);
        $session->save();

        if (!$session->player_id) {
            $preview = $this->setting('guest_preview') ? $this->sessionCredits($session, null, true) : 0;
            $session->update(['preview_credits' => $preview]);

            return ['credits' => 0, 'awards' => [], 'preview' => $preview];
        }

        $awards = $this->sessionCredits($session, $session->player, false);
        $total = array_sum(array_column($awards, 'credits'));
        $session->update(['credits' => $total]);

        app(EngageTraxService::class)->track($session->player, (int) $session->api_client_id, 'game_played', [
            'game'    => $session->game->slug,
            'seconds' => (int) $session->active_seconds,
            'score'   => $session->score,
            'counted' => (bool) $session->counted,
            'credits' => (int) $total,
        ], 'play_' . $session->id);

        return ['credits' => $total, 'awards' => $awards, 'preview' => 0];
    }

    // credits for one session. Guests ($preview): a number. Players: a list of what was paid.
    private function sessionCredits(PlaySession $session, ?Player $player, bool $preview)
    {
        $game = $session->game;
        $none = $preview ? 0 : [];
        $appId = (int) $session->api_client_id;   // which arcade (and wallet) the match was played in

        if (!$this->setting('earning_enabled') || !$game->earning_enabled) {
            return $none;
        }
        if ($player && !$player->isActive()) {
            return $none;
        }

        // too many matches in an hour: no credits, flag for the admin
        $who = $player ? ['player_id', $player->id] : ['visitor', $session->visitor];
        $lastHour = PlaySession::where($who[0], $who[1])->where('counted', true)
            ->where('ended_at', '>=', now()->subHour())->count();
        if ($lastHour > (int) $this->setting('max_matches_per_hour')) {
            $session->update(['flag' => 'too many matches in an hour']);

            return $none;
        }

        $factor = $this->boost($player, $game, $appId);
        $awards = [];
        $sum = 0;

        // play time: credits per N minutes of active play today (in this arcade)
        $before = (int) PlaySession::where($who[0], $who[1])
            ->where('started_at', '>=', $this->dayStart())
            ->where(fn ($q) => $appId ? $q->where('api_client_id', $appId) : $q->whereNull('api_client_id'))
            ->where('id', '!=', $session->id)
            ->sum('active_seconds');
        foreach ($this->rules('play_time', $player, $game, $appId) as $rule) {
            $step = max(1, (int) $rule->every_minutes) * 60;
            $units = intdiv($before + $session->active_seconds, $step) - intdiv($before, $step);
            if ($preview && !$player) {
                $units = intdiv($session->active_seconds, $step);   // guests: this match only
            }
            $amount = (int) floor($units * $rule->amount * $factor);
            if ($amount > 0) {
                $sum += $amount;
                $awards[] = [$rule, $amount, 'earn'];
            }
        }

        if ($session->counted) {
            foreach ($this->rules('match', $player, $game, $appId) as $rule) {
                $amount = (int) floor($rule->amount * $factor);
                $sum += $amount;
                $awards[] = [$rule, $amount, 'earn'];
            }
        }

        if ($preview) {
            return $sum;
        }

        $paid = [];
        $extra = ['play_session_id' => $session->id];
        $wallet = $this->wallet($player, $appId);
        foreach ($awards as [$rule, $amount, $type]) {
            if ($got = $this->giveForRule($wallet, $rule, $amount, $type, $extra)) {
                $paid[] = ['label' => $rule->name, 'credits' => $got];
            }
        }

        if ($session->counted) {
            // first finished match of this game, ever
            foreach ($this->rules('discovery', $player, $game, $appId) as $rule) {
                if ($got = $this->giveOnce($wallet, $rule, 'game:' . $game->id, $rule->amount, 'bonus', $extra)) {
                    $paid[] = ['label' => $rule->name, 'credits' => $got];
                }
            }

            // beat your own best (once a day per game)
            if ($session->score !== null) {
                $best = PlaySession::where('player_id', $player->id)->where('game_id', $game->id)
                    ->where('id', '!=', $session->id)->where('counted', true)->whereNotNull('score');
                $best = $game->lower_is_better ? $best->min('score') : $best->max('score');
                $beaten = $best !== null && ($game->lower_is_better ? $session->score < $best : $session->score > $best);
                if ($beaten) {
                    foreach ($this->rules('personal_best', $player, $game, $appId) as $rule) {
                        $period = 'pb:' . $game->id . ':' . $this->today();
                        if ($got = $this->giveOnce($wallet, $rule, $period, $rule->amount, 'bonus', $extra)) {
                            $paid[] = ['label' => $rule->name, 'credits' => $got];
                        }
                    }
                }
            }
        }

        return $paid;
    }

    // ---------- goals, milestones, nudges ----------

    // numbers for today (or all time) for a player or a guest
    public function metrics(?Player $player, ?string $visitor, bool $allTime = false, int $appId = 0): array
    {
        $query = PlaySession::query()->join('games', 'games.id', '=', 'play_sessions.game_id');
        $player ? $query->where('play_sessions.player_id', $player->id) : $query->where('play_sessions.visitor', $visitor ?: '-');
        $appId ? $query->where('play_sessions.api_client_id', $appId) : $query->whereNull('play_sessions.api_client_id');
        if (!$allTime) {
            $query->where('play_sessions.started_at', '>=', $this->dayStart());
        }

        $rows = $query->get(['play_sessions.game_id', 'play_sessions.active_seconds', 'play_sessions.counted', 'games.category']);
        $counted = $rows->where('counted', true);

        return [
            'matches'    => $counted->count(),
            'minutes'    => intdiv((int) $rows->sum('active_seconds'), 60),
            'games'      => $counted->pluck('game_id')->unique()->count(),
            'categories' => $counted->groupBy(fn ($r) => strtolower((string) $r->category))->map->count()->all(),
        ];
    }

    private function progressFor(RewardRule $rule, array $metrics): int
    {
        if ($rule->metric === 'category_matches') {
            return (int) ($metrics['categories'][strtolower((string) $rule->category)] ?? 0);
        }

        return (int) ($metrics[$rule->metric] ?? 0);
    }

    // daily goals + milestones with progress, for the "Today" card
    public function goals(?Player $player, ?string $visitor = null, int $appId = 0): array
    {
        $today = $this->metrics($player, $visitor, false, $appId);
        $life = $player ? $this->metrics($player, null, true, $appId) : $today;
        $claimed = $player
            ? DB::table('reward_claims')->where('player_id', $player->id)->where('app_id', $appId)
                ->whereIn('period', [$this->today(), 'once'])->get(['reward_rule_id', 'period'])
                ->map(fn ($c) => $c->reward_rule_id . '|' . $c->period)->all()
            : [];

        $list = [];
        foreach (['daily_goal' => $today, 'milestone' => $life] as $type => $metrics) {
            foreach ($this->rules($type, $player, null, $appId) as $rule) {
                $period = $type === 'daily_goal' ? $this->today() : 'once';
                $done = in_array($rule->id . '|' . $period, $claimed, true);
                if ($type === 'milestone' && $done) {
                    continue;   // finished milestones disappear
                }
                $target = max(1, (int) $rule->target);
                $progress = min($target, $this->progressFor($rule, $metrics));
                $list[] = [
                    'rule'      => $rule,
                    'type'      => $type,
                    'progress'  => $progress,
                    'target'    => $target,
                    'percent'   => (int) round($progress / $target * 100),
                    'claimed'   => $done,
                    'claimable' => !$done && $progress >= $target,
                    'remaining' => $target - $progress,
                ];
            }
        }

        return $list;
    }

    public function claim(Player $player, RewardRule $rule, int $appId = 0): array
    {
        if (!$rule->needsClaim() || !$player->isActive() || !$this->setting('earning_enabled')) {
            return ['success' => false, 'message' => 'This reward can’t be claimed.'];
        }

        $goal = collect($this->goals($player, null, $appId))->first(fn ($g) => $g['rule']->id === $rule->id);
        if (!$goal || !$goal['claimable']) {
            return ['success' => false, 'message' => $goal && $goal['claimed'] ? 'Already claimed.' : 'Not finished yet.'];
        }

        $wallet = $this->wallet($player, $appId);
        if ($rule->type === 'daily_goal' && $this->capLeft($wallet) <= 0) {
            return ['success' => false, 'message' => 'You’ve reached today’s credit limit, so this goal can’t pay today.'];
        }

        $period = $rule->type === 'daily_goal' ? $this->today() : 'once';
        $paid = $this->giveOnce($wallet, $rule, $period, $rule->amount, 'claim');

        return $paid > 0
            ? ['success' => true, 'credits' => $paid, 'balance' => $wallet->credits, 'message' => "+{$paid} credits"]
            : ['success' => false, 'message' => 'Already claimed.'];
    }

    // the one line that pushes the player to the nearest reward
    public function nudge(?Player $player, array $goals, int $appId = 0): ?string
    {
        if ($player && $this->dailyCap() > 0 && $this->capLeft($this->wallet($player, $appId)) <= 0) {
            return 'You’ve earned today’s maximum. New credits tomorrow!';
        }

        $ready = collect($goals)->firstWhere('claimable', true);
        if ($ready) {
            return "Your “{$ready['rule']->name}” reward is ready. Claim {$ready['rule']->amount} credits!";
        }

        $next = collect($goals)->where('claimed', false)->where('type', 'daily_goal')->sortBy(fn ($g) => $g['remaining'] / $g['target'])->first()
            ?? collect($goals)->where('claimed', false)->sortBy(fn ($g) => $g['remaining'] / $g['target'])->first();
        if (!$next) {
            return null;
        }

        $n = $next['remaining'];
        $unit = match ($next['rule']->metric) {
            'minutes'          => $n === 1 ? 'minute' : 'minutes',
            'games'            => $n === 1 ? 'new game' : 'different games',
            'category_matches' => Str::lower((string) $next['rule']->category) . ($n === 1 ? ' match' : ' matches'),
            default            => $n === 1 ? 'match' : 'matches',
        };
        $what = $next['type'] === 'daily_goal' ? 'today’s' : 'the';

        return $player
            ? "Play {$n} more {$unit} to claim {$what} {$next['rule']->amount}-credit bonus."
            : "Play {$n} more {$unit} — sign in to claim {$next['rule']->amount} credits.";
    }

    // everything the "Today" card and the header need
    public function summary(?Player $player, ?string $visitor = null, int $appId = 0): array
    {
        $goals = $this->goals($player, $visitor, $appId);
        $wallet = $player ? $this->wallet($player, $appId) : null;

        $preview = 0;
        if (!$player && $visitor && $this->setting('guest_preview')) {
            $preview = (int) PlaySession::where('visitor', $visitor)
                ->where(fn ($q) => $appId ? $q->where('api_client_id', $appId) : $q->whereNull('api_client_id'))
                ->where('started_at', '>=', $this->dayStart())->sum('preview_credits');
        }

        return [
            'balance'      => $wallet?->credits ?? 0,
            'earned_today' => $wallet ? $this->earnedToday($wallet) : 0,
            'daily_cap'    => $this->dailyCap(),
            'streak'       => $wallet?->streak_days ?? 0,
            'lifetime_earned'    => $wallet?->lifetime_earned ?? 0,
            'lifetime_converted' => $wallet?->lifetime_converted ?? 0,
            'goals'        => $goals,
            'nudge'        => $this->nudge($player, $goals, $appId),
            'preview'      => $preview,
            'earning_on'   => (bool) $this->setting('earning_enabled'),
        ];
    }

    // ---------- calls to apps ----------

    /*
    | POST json to an app. Headers:
    |   X-TNZ-Timestamp: unix time
    |   X-TNZ-Signature: hex hmac_sha256("{timestamp}.{body}", app_secret)
    | The app must answer json with "success": true|false.
    */
    public function callApp(ApiClient $client, ?string $url, array $payload): array
    {
        if (!$url) {
            return ['success' => false, 'message' => "{$client->name} isn’t set up for this yet."];
        }

        $body = json_encode($payload);
        $time = (string) time();
        $signature = hash_hmac('sha256', $time . '.' . $body, (string) $client->app_secret);

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'Accept'          => 'application/json',
                    'X-TNZ-Timestamp' => $time,
                    'X-TNZ-Signature' => $signature,
                ])
                ->withBody($body, 'application/json')
                ->post($url);

            $data = $response->json();
            if (!is_array($data) || !array_key_exists('success', $data)) {
                return ['success' => false, 'message' => "{$client->name} sent an unexpected answer.", 'raw' => Str::limit($response->body(), 500)];
            }

            return $data;
        } catch (\Throwable $e) {
            Log::warning('App call failed', ['app' => $client->name, 'url' => $url, 'error' => $e->getMessage()]);

            return ['success' => false, 'message' => "Couldn’t reach {$client->name}. Try again in a moment."];
        }
    }

    // ask the app to send an OTP. Returns ['success', 'message', 'otp' => OtpRequest]
    public function sendAppOtp(ApiClient $client, string $identifier, string $purpose, ?Player $player = null, array $payload = []): array
    {
        $recent = OtpRequest::where('api_client_id', $client->id)->where('identifier', $identifier)
            ->where('created_at', '>=', now()->subMinutes(10))->count();
        if ($recent >= 5) {
            return ['success' => false, 'message' => 'Too many codes requested. Try again in 10 minutes.'];
        }

        $answer = $this->callApp($client, $client->otp_send_url, ['identifier' => $identifier, 'purpose' => $purpose]);
        if (empty($answer['success'])) {
            return ['success' => false, 'message' => $answer['message'] ?? "{$client->name} couldn’t send a code."];
        }

        $otp = OtpRequest::create([
            'token'          => Str::random(40),
            'api_client_id'  => $client->id,
            'player_id'      => $player?->id,
            'identifier'     => $identifier,
            'purpose'        => $purpose,
            'app_request_id' => isset($answer['request_id']) ? (string) $answer['request_id'] : null,
            'payload'        => $payload,
            'expires_at'     => now()->addMinutes(5),
        ]);

        return ['success' => true, 'message' => $answer['message'] ?? "{$client->name} sent you a code.", 'otp' => $otp];
    }

    // check the code with the app. Returns ['success', 'message', 'name' => optional]
    public function verifyAppOtp(OtpRequest $otp, string $code): array
    {
        if (!$otp->isUsable()) {
            return ['success' => false, 'message' => 'This code has expired. Ask for a new one.'];
        }
        $otp->increment('attempts');

        $answer = $this->callApp($otp->client, $otp->client->otp_verify_url, [
            'identifier' => $otp->identifier,
            'request_id' => $otp->app_request_id,
            'otp'        => trim($code),
            'purpose'    => $otp->purpose,
        ]);
        if (empty($answer['success'])) {
            return ['success' => false, 'message' => $answer['message'] ?? 'Wrong code.'];
        }

        $otp->update(['used_at' => now()]);

        return ['success' => true, 'message' => 'Verified.', 'name' => $answer['name'] ?? null];
    }

    // ---------- conversions ----------

    // credits -> [coins, credits actually used]. 305 credits at 100:10 = 30 coins for 300 credits.
    public function quote(ApiClient $client, int $credits): array
    {
        $rateCredits = max(1, $client->rate_credits);
        $rateCoins = max(1, $client->rate_coins);
        $coins = intdiv($credits * $rateCoins, $rateCredits);
        $used = (int) ceil($coins * $rateCredits / $rateCoins);

        return [$coins, $used];
    }

    // credits a guest would have earned today in this arcade (shown in the header)
    public function guestPreview(?string $visitor, int $appId = 0): int
    {
        if (!$visitor || !$this->setting('guest_preview')) {
            return 0;
        }

        return (int) PlaySession::where('visitor', $visitor)->whereNull('player_id')
            ->where(fn ($q) => $appId ? $q->where('api_client_id', $appId) : $q->whereNull('api_client_id'))
            ->where('started_at', '>=', $this->dayStart())
            ->sum('preview_credits');
    }

    // a guest just signed in: today's guest credits in this arcade go into their wallet (daily cap applies)
    public function keepGuestCredits(Player $player, ?string $visitor, int $appId = 0): int
    {
        if (!$visitor || !str_starts_with($visitor, 'web:')) {
            return 0;
        }

        $sessions = PlaySession::where('visitor', $visitor)->whereNull('player_id')
            ->where(fn ($q) => $appId ? $q->where('api_client_id', $appId) : $q->whereNull('api_client_id'))
            ->where('started_at', '>=', $this->dayStart())
            ->where('preview_credits', '>', 0);
        $total = (int) (clone $sessions)->sum('preview_credits');

        // the sessions are theirs now, so the same credits can't be kept twice
        PlaySession::where('visitor', $visitor)->whereNull('player_id')
            ->where(fn ($q) => $appId ? $q->where('api_client_id', $appId) : $q->whereNull('api_client_id'))
            ->where('started_at', '>=', $this->dayStart())
            ->update(['player_id' => $player->id]);

        return $total > 0
            ? $this->give($this->wallet($player, $appId), $total, 'earn', 'Credits from playing before signing in')
            : 0;
    }

    // guests in an app's arcade: seconds of free play left today. null = no limit.
    // gate apps: 0 (sign up first). timed apps: guest_minutes a day.
    public function guestSecondsLeft(?ApiClient $app, ?string $visitor): ?int
    {
        if (!$app || $app->guest_mode === 'free' || !$app->guest_mode) {
            return null;
        }
        if ($app->guest_mode === 'gate') {
            return 0;
        }

        $played = $visitor
            ? (int) PlaySession::where('visitor', $visitor)->whereNull('player_id')->where('api_client_id', $app->id)
                ->where('started_at', '>=', $this->dayStart())->sum('active_seconds')
            : 0;

        return max(0, $app->guest_minutes * 60 - $played);
    }

    // for the home page: "250 credits = 25 ESL coins, convert now" or "earn 60 more to convert"
    // app arcade: that app. TNZ Play: a linked app first, else the app with the lowest minimum.
    public function convertHint(Player $player, int $appId = 0): ?array
    {
        $apps = ApiClient::where('is_active', true)->where('convert_enabled', true)->whereNotNull('credit_url')
            ->when($appId, fn ($q) => $q->whereKey($appId))
            ->orderBy('min_credits')
            ->get();
        if ($apps->isEmpty()) {
            return null;
        }

        $linked = $player->identities()->pluck('api_client_id')->all();
        $client = $apps->first(fn ($a) => in_array($a->id, $linked, true)) ?? $apps->first();
        $balance = $this->wallet($player, $appId)->credits;
        [$coins] = $this->quote($client, $balance);

        return [
            'app'     => $client->name,
            'coin'    => $client->coin_name,
            'credits' => $balance,
            'coins'   => $coins,
            'min'     => $client->min_credits,
            'ready'   => $balance >= $client->min_credits && $coins >= 1,
            'need'    => max(0, $client->min_credits - $balance),
            'percent' => $client->min_credits > 0 ? min(100, (int) floor($balance / $client->min_credits * 100)) : 100,
        ];
    }

    // checks before a conversion. Returns an error message or null.
    public function conversionError(PlayerWallet $wallet, ApiClient $client, int $credits): ?string
    {
        $player = $wallet->player;
        if (!$client->is_active || !$client->convert_enabled || !$client->credit_url) {
            return "Converting to {$client->name} isn’t available right now.";
        }
        // an app's wallet only converts to that app; the TNZ wallet converts to any app
        if ($wallet->app_id && $wallet->app_id !== $client->id) {
            return "These credits can only be converted to {$wallet->label()}.";
        }
        if (!$player->isActive()) {
            return 'Your wallet is frozen. Contact support.';
        }
        if ($credits < $client->min_credits) {
            return "The minimum is {$client->min_credits} credits.";
        }
        [$coins, $used] = $this->quote($client, $credits);
        if ($coins < 1) {
            return 'That’s too few credits for one ' . Str::singular($client->coin_name) . '.';
        }
        if ($used > $wallet->credits) {
            return 'You don’t have enough credits.';
        }
        if ($client->max_credits_day) {
            $today = (int) Conversion::where('player_id', $player->id)->where('api_client_id', $client->id)
                ->whereIn('status', ['pending', 'completed'])->where('created_at', '>=', $this->dayStart())->sum('credits');
            if ($today + $used > $client->max_credits_day) {
                return "You can convert up to {$client->max_credits_day} credits a day to {$client->name}. Left today: " . max(0, $client->max_credits_day - $today) . '.';
            }
        }

        return null;
    }

    // take the credits, then ask the app to add the coins. Refunds if the app says no.
    public function convert(PlayerWallet $wallet, ApiClient $client, string $identifier, int $credits): Conversion
    {
        [$coins, $used] = $this->quote($client, $credits);

        $conversion = DB::transaction(function () use ($wallet, $client, $identifier, $coins, $used) {
            $conversion = Conversion::create([
                'player_id'     => $wallet->player_id,
                'api_client_id' => $client->id,
                'wallet_app_id' => $wallet->app_id,
                'identifier'    => $identifier,
                'credits'       => $used,
                'coins'         => $coins,
                'rate_credits'  => $client->rate_credits,
                'rate_coins'    => $client->rate_coins,
                'status'        => 'pending',
            ]);
            $taken = $this->give($wallet, -$used, 'convert', "To {$client->name}: {$coins} {$client->coin_name}",
                ['conversion_id' => $conversion->id], false);
            if ($taken === 0) {
                throw new \RuntimeException('Not enough credits.');
            }

            return $conversion;
        });

        return $this->deliver($conversion);
    }

    // send the coins to the app (3 tries). The same conversion_id is sent each time,
    // so the app can make sure it never adds the coins twice.
    public function deliver(Conversion $conversion): Conversion
    {
        $client = $conversion->client;
        $answer = [];

        for ($try = 1; $try <= 3; $try++) {
            $conversion->increment('attempts');
            $answer = $this->callApp($client, $client->credit_url, [
                'identifier'    => $conversion->identifier,
                'coins'         => $conversion->coins,
                'conversion_id' => 'tnz-' . $conversion->id,
                'credits'       => $conversion->credits,
            ]);
            if (!empty($answer['success'])) {
                break;
            }
            if ($try < 3) {
                usleep(400000);
            }
        }

        $conversion->response = Str::limit(json_encode($answer), 1000);

        if (!empty($answer['success'])) {
            $conversion->status = 'completed';
            $conversion->completed_at = now();
            $conversion->save();
            $this->etxConversion($conversion, 'credits_converted');

            return $conversion;
        }

        $conversion->status = 'failed';
        $conversion->save();
        $this->give($this->wallet($conversion->player, (int) $conversion->wallet_app_id), $conversion->credits, 'refund',
            "Refund: {$client->name} didn’t accept the conversion", ['conversion_id' => $conversion->id], false);
        $this->etxConversion($conversion, 'conversion_failed');

        return $conversion;
    }

    // EngageTrax: a conversion went through (credits_converted) or was refunded (conversion_failed)
    private function etxConversion(Conversion $conversion, string $event): void
    {
        app(EngageTraxService::class)->track($conversion->player, (int) $conversion->wallet_app_id, $event, [
            'credits'   => (int) $conversion->credits,
            'coins'     => (int) $conversion->coins,
            'coin_name' => $conversion->client->coin_name,
            'to'        => $conversion->client->name,
        ], ($event === 'credits_converted' ? 'cv_' : 'cvf_') . $conversion->id);
    }

    // ---------- admin numbers ----------

    // economy numbers for a period (default: today). $start null = since the beginning.
    public function stats(?Carbon $start = null, ?Carbon $end = null, bool $allTime = false): array
    {
        $start = $allTime ? null : ($start ?? $this->dayStart());
        $end = $end ?? now();
        $between = fn ($q) => $q->when($start, fn ($q) => $q->where('created_at', '>=', $start))->where('created_at', '<=', $end);

        return [
            'players'     => Player::count(),
            'new_players' => Player::where($between)->count(),
            // played a match in the period
            'active'      => PlaySession::whereNotNull('player_id')
                ->when($start, fn ($q) => $q->where('started_at', '>=', $start))->where('started_at', '<=', $end)
                ->distinct()->count('player_id'),
            'issued'      => (int) CreditTransaction::whereIn('type', self::EARN_TYPES)->where('amount', '>', 0)->where($between)->sum('amount'),
            'converted'   => (int) Conversion::where('status', 'completed')->where($between)->sum('credits'),
            'outstanding' => (int) PlayerWallet::sum('credits'),
            'failed'      => Conversion::where('status', 'failed')->where($between)->count(),
            // per wallet: [players, credits now, earned in the period]
            'by_app'      => $this->statsByApp($between),
        ];
    }

    private function statsByApp(\Closure $between): array
    {
        $wallets = PlayerWallet::selectRaw('app_id, count(*) as players, sum(credits) as credits')->groupBy('app_id')->get()->keyBy('app_id');
        $earned = CreditTransaction::selectRaw('app_id, sum(amount) as earned')->whereIn('type', self::EARN_TYPES)->where('amount', '>', 0)
            ->where($between)->groupBy('app_id')->pluck('earned', 'app_id');
        $names = ApiClient::pluck('name', 'id');

        $rows = [];
        foreach ($wallets->keys()->merge($earned->keys())->unique()->sort() as $appId) {
            $rows[] = [
                'app_id'  => (int) $appId,
                'name'    => $appId ? ($names[$appId] ?? 'App #' . $appId) : config('gamehub.brand_title'),
                'players' => (int) ($wallets[$appId]->players ?? 0),
                'credits' => (int) ($wallets[$appId]->credits ?? 0),
                'earned'  => (int) ($earned[$appId] ?? 0),
            ];
        }

        return $rows;
    }
}
