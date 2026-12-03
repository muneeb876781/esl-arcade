<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| 1) One wallet per app. Players from ESL earn into their ESL wallet (only converts to ESL),
|    players from ZVL into their ZVL wallet, direct players into the TNZ wallet (app_id 0).
| 2) Each app gets its own arcade: name, logo, colours, address and only its games.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('player_wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('player_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('app_id')->default(0);      // api_clients.id, 0 = TNZ Play wallet
            $table->unsignedBigInteger('credits')->default(0);
            $table->unsignedBigInteger('lifetime_earned')->default(0);
            $table->unsignedBigInteger('lifetime_converted')->default(0);
            $table->date('last_active_on')->nullable();             // daily visit + streak, per wallet
            $table->unsignedInteger('streak_days')->default(0);
            $table->timestamps();
            $table->unique(['player_id', 'app_id']);
            $table->index(['app_id', 'credits']);
        });

        // move existing balances into the TNZ wallet
        $now = now();
        DB::table('players')->orderBy('id')->chunk(500, function ($players) use ($now) {
            DB::table('player_wallets')->insert($players->map(fn ($p) => [
                'player_id'          => $p->id,
                'app_id'             => 0,
                'credits'            => $p->credits,
                'lifetime_earned'    => $p->lifetime_earned,
                'lifetime_converted' => $p->lifetime_converted,
                'last_active_on'     => $p->last_active_on,
                'streak_days'        => $p->streak_days,
                'created_at'         => $now,
                'updated_at'         => $now,
            ])->all());
        });

        Schema::table('players', function (Blueprint $table) {
            $table->dropColumn(['credits', 'lifetime_earned', 'lifetime_converted', 'last_active_on', 'streak_days']);
        });

        Schema::table('credit_transactions', function (Blueprint $table) {
            $table->unsignedBigInteger('app_id')->default(0)->after('player_id');
            $table->index(['player_id', 'app_id', 'created_at']);
        });

        // rewards are claimed per wallet (daily goal in ESL and in TNZ are separate)
        Schema::table('reward_claims', function (Blueprint $table) {
            $table->unsignedBigInteger('app_id')->default(0)->after('player_id');
            $table->unique(['player_id', 'app_id', 'reward_rule_id', 'period'], 'reward_claims_wallet_unique');
        });
        Schema::table('reward_claims', function (Blueprint $table) {
            $table->dropUnique(['player_id', 'reward_rule_id', 'period']);
        });

        // which wallet paid for a conversion (refunds go back there)
        Schema::table('conversions', function (Blueprint $table) {
            $table->unsignedBigInteger('wallet_app_id')->default(0)->after('api_client_id');
        });

        Schema::table('api_clients', function (Blueprint $table) {
            $table->string('arcade_name', 60)->nullable();          // "ESL Arcade"; empty = app name
            $table->string('arcade_host', 150)->nullable()->unique(); // games.jazzesl.com.pk (optional)
            $table->string('arcade_logo')->nullable();
            $table->string('theme_mode', 10)->default('light');      // light | dark
            $table->string('theme_accent', 7)->nullable();           // buttons, links
            $table->string('theme_on_accent', 7)->nullable();        // text on buttons
            $table->string('theme_highlight', 7)->nullable();        // badges, coin chip
            $table->string('theme_bg', 7)->nullable();               // page
            $table->string('theme_card', 7)->nullable();             // cards, panels
            $table->string('theme_font', 40)->nullable();            // heading font
            $table->boolean('theme_caps')->default(false);           // headings in capitals
        });
    }

    public function down(): void
    {
        Schema::table('api_clients', function (Blueprint $table) {
            $table->dropUnique(['arcade_host']);
            $table->dropColumn(['arcade_name', 'arcade_host', 'arcade_logo', 'theme_mode', 'theme_accent', 'theme_on_accent',
                'theme_highlight', 'theme_bg', 'theme_card', 'theme_font', 'theme_caps']);
        });
        Schema::table('conversions', fn (Blueprint $table) => $table->dropColumn('wallet_app_id'));
        Schema::table('reward_claims', function (Blueprint $table) {
            $table->unique(['player_id', 'reward_rule_id', 'period']);
        });
        Schema::table('reward_claims', function (Blueprint $table) {
            $table->dropUnique('reward_claims_wallet_unique');
            $table->dropColumn('app_id');
        });
        Schema::table('credit_transactions', function (Blueprint $table) {
            $table->dropIndex(['player_id', 'app_id', 'created_at']);
            $table->dropColumn('app_id');
        });
        Schema::table('players', function (Blueprint $table) {
            $table->unsignedBigInteger('credits')->default(0);
            $table->unsignedBigInteger('lifetime_earned')->default(0);
            $table->unsignedBigInteger('lifetime_converted')->default(0);
            $table->date('last_active_on')->nullable();
            $table->unsignedInteger('streak_days')->default(0);
        });
        // put the TNZ wallet back on the player (app wallets can't go anywhere)
        foreach (DB::table('player_wallets')->where('app_id', 0)->get() as $w) {
            DB::table('players')->where('id', $w->player_id)->update([
                'credits'            => $w->credits,
                'lifetime_earned'    => $w->lifetime_earned,
                'lifetime_converted' => $w->lifetime_converted,
                'last_active_on'     => $w->last_active_on,
                'streak_days'        => $w->streak_days,
            ]);
        }
        Schema::dropIfExists('player_wallets');
    }
};
