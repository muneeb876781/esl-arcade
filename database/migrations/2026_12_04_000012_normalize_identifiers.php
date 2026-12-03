<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| Mobile numbers are stored in one format: 923001234567.
| Before this, "03001234567" (typed on the sign-in form) and "923001234567" (sent by the app)
| became two different accounts. This changes stored numbers to 923... and merges such
| duplicate accounts into one (wallets added together, history moved).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('api_clients', function (Blueprint $table) {
            // msisdn = Pakistani mobile number, always saved as 923xxxxxxxxx; text = saved as typed
            $table->string('identifier_type', 10)->default('msisdn')->after('identifier_label');
        });

        $identities = DB::table('player_identities')
            ->join('api_clients', 'api_clients.id', '=', 'player_identities.api_client_id')
            ->where('api_clients.identifier_type', 'msisdn')
            ->orderBy('player_identities.id')
            ->get(['player_identities.*']);

        foreach ($identities as $identity) {
            $msisdn = $this->msisdn($identity->identifier);
            if (!$msisdn || $msisdn === $identity->identifier) {
                continue;
            }

            $same = DB::table('player_identities')
                ->where('api_client_id', $identity->api_client_id)
                ->where('identifier', $msisdn)
                ->first();

            if (!$same) {
                DB::table('player_identities')->where('id', $identity->id)->update(['identifier' => $msisdn]);
                continue;
            }

            // the same number already has an account: merge this one into it
            DB::transaction(function () use ($identity, $same) {
                $this->mergePlayers((int) $identity->player_id, (int) $same->player_id);
                DB::table('player_identities')->where('id', $identity->id)->delete();
            });
        }

        // numbers in conversions and OTP requests too (history only)
        foreach (['conversions', 'otp_requests'] as $table) {
            foreach (DB::table($table)->where('identifier', 'like', '0%')->orWhere('identifier', 'like', '+%')->get(['id', 'identifier']) as $row) {
                if ($msisdn = $this->msisdn($row->identifier)) {
                    DB::table($table)->where('id', $row->id)->update(['identifier' => $msisdn]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('api_clients', fn (Blueprint $table) => $table->dropColumn('identifier_type'));
    }

    private function msisdn(string $value): ?string
    {
        $digits = preg_replace('/\D+/', '', $value);
        if (str_starts_with($digits, '0092')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '03') && strlen($digits) === 11) {
            $digits = '92' . substr($digits, 1);
        } elseif (str_starts_with($digits, '3') && strlen($digits) === 10) {
            $digits = '92' . $digits;
        }

        return preg_match('/^923\d{9}$/', $digits) ? $digits : null;
    }

    // move everything of player $from into player $into, then delete $from
    private function mergePlayers(int $from, int $into): void
    {
        if ($from === $into) {
            return;
        }

        // wallets: add balances together for the same app
        foreach (DB::table('player_wallets')->where('player_id', $from)->get() as $w) {
            $target = DB::table('player_wallets')->where('player_id', $into)->where('app_id', $w->app_id)->first();
            if (!$target) {
                DB::table('player_wallets')->where('id', $w->id)->update(['player_id' => $into]);
                continue;
            }
            DB::table('player_wallets')->where('id', $target->id)->update([
                'credits'            => $target->credits + $w->credits,
                'lifetime_earned'    => $target->lifetime_earned + $w->lifetime_earned,
                'lifetime_converted' => $target->lifetime_converted + $w->lifetime_converted,
                'streak_days'        => max($target->streak_days, $w->streak_days),
                'last_active_on'     => max((string) $target->last_active_on, (string) $w->last_active_on) ?: null,
                'updated_at'         => now(),
            ]);
            DB::table('player_wallets')->where('id', $w->id)->delete();
        }

        // rewards already claimed: keep one per reward and period
        foreach (DB::table('reward_claims')->where('player_id', $from)->get() as $c) {
            DB::table('reward_claims')->insertOrIgnore([
                'player_id' => $into, 'app_id' => $c->app_id, 'reward_rule_id' => $c->reward_rule_id,
                'period' => $c->period, 'credits' => $c->credits, 'created_at' => $c->created_at,
            ]);
        }
        DB::table('reward_claims')->where('player_id', $from)->delete();

        // history
        foreach (['credit_transactions', 'play_sessions', 'conversions', 'otp_requests'] as $table) {
            DB::table($table)->where('player_id', $from)->update(['player_id' => $into]);
        }

        // other linked apps
        foreach (DB::table('player_identities')->where('player_id', $from)->get() as $i) {
            $has = DB::table('player_identities')->where('player_id', $into)->where('api_client_id', $i->api_client_id)->exists();
            if (!$has) {
                DB::table('player_identities')->where('id', $i->id)->update(['player_id' => $into]);
            }
        }

        // name, email and password if the kept account has none
        $a = DB::table('players')->where('id', $from)->first();
        $b = DB::table('players')->where('id', $into)->first();
        $fill = [];
        foreach (['name', 'email', 'password'] as $field) {
            if (empty($b->$field) && !empty($a->$field)) {
                $fill[$field] = $a->$field;
            }
        }
        if ($fill) {
            DB::table('players')->where('id', $from)->update(['email' => null]);   // email is unique
            DB::table('players')->where('id', $into)->update($fill);
        }

        DB::table('player_identities')->where('player_id', $from)->delete();
        DB::table('players')->where('id', $from)->delete();
    }
};
