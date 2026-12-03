<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Players (site users, not admins), their wallet + ledger, play sessions,
| reward rules (perks / bonuses / goals), OTPs sent through apps, and conversions to apps.
*/
return new class extends Migration
{
    public function up(): void
    {
        // People who play. Wallet balance lives here; every change is in credit_transactions.
        Schema::create('players', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->nullable();
            $table->string('email', 150)->nullable()->unique();
            $table->string('password')->nullable();               // empty for players who only use an app sign-in
            $table->unsignedBigInteger('credits')->default(0);    // wallet balance
            $table->unsignedBigInteger('lifetime_earned')->default(0);
            $table->unsignedBigInteger('lifetime_converted')->default(0);
            $table->string('status', 20)->default('active');      // active | frozen | banned
            $table->date('last_active_on')->nullable();           // for daily login + streak
            $table->unsignedInteger('streak_days')->default(0);
            $table->timestamp('last_seen_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        // A player's accounts in apps (ESL number, ZVL id...). One app identity = one player.
        Schema::create('player_identities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('player_id')->constrained()->cascadeOnDelete();
            $table->foreignId('api_client_id')->constrained()->cascadeOnDelete();
            $table->string('identifier', 150);
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->unique(['api_client_id', 'identifier']);
            $table->unique(['player_id', 'api_client_id']);
        });

        // Every credit movement. balance_after makes the history easy to read and check.
        Schema::create('credit_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('player_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);                           // earn | bonus | claim | convert | refund | admin
            $table->bigInteger('amount');                         // + added, - removed
            $table->unsignedBigInteger('balance_after');
            $table->unsignedBigInteger('reward_rule_id')->nullable();
            $table->unsignedBigInteger('play_session_id')->nullable();
            $table->unsignedBigInteger('conversion_id')->nullable();
            $table->unsignedBigInteger('admin_id')->nullable();
            $table->string('note', 255)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['player_id', 'created_at']);
            $table->index(['type', 'created_at']);
        });

        // One row per match. Active time comes from heartbeats the game page sends while visible.
        Schema::create('play_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('token', 40)->unique();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->foreignId('player_id')->nullable()->constrained()->nullOnDelete();
            $table->string('visitor', 64)->nullable();            // guest cookie (no credits, preview only)
            $table->unsignedBigInteger('api_client_id')->nullable(); // app the player came from
            $table->unsignedInteger('active_seconds')->default(0);
            $table->bigInteger('score')->nullable();
            $table->unsignedInteger('credits')->default(0);       // credited to the wallet
            $table->unsignedInteger('preview_credits')->default(0); // what a guest would have earned
            $table->boolean('counted')->default(false);           // a finished match (long enough)
            $table->string('flag', 100)->nullable();              // why no credits (too fast, too many...)
            $table->timestamp('started_at')->nullable();
            $table->timestamp('last_beat_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->index(['player_id', 'started_at']);
            $table->index(['visitor', 'started_at']);
            $table->index(['game_id', 'ended_at']);
        });

        // Perks, bonuses, goals, missions, milestones, boosts — all set by the admin.
        Schema::create('reward_rules', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30);                           // signup | link_app | daily_login | streak | play_time | match | discovery | personal_best | daily_goal | milestone | boost
            $table->string('name', 100);
            $table->string('description', 255)->nullable();
            $table->unsignedInteger('amount')->default(0);        // credits
            $table->string('metric', 30)->nullable();             // goals/milestones: matches | minutes | games | category_matches
            $table->unsignedInteger('target')->nullable();        // goal target, or max streak days
            $table->string('category', 50)->nullable();           // for category_matches
            $table->unsignedInteger('every_minutes')->nullable(); // play_time: credits per N minutes
            $table->decimal('multiplier', 5, 2)->nullable();      // boost: x2 ...
            $table->foreignId('game_id')->nullable()->constrained()->nullOnDelete(); // boost one game
            $table->unsignedInteger('daily_cap')->nullable();     // most credits a day from this rule
            $table->string('days', 20)->nullable();               // boost: "5,6" = Fri, Sat (1 = Mon)
            $table->time('time_from')->nullable();
            $table->time('time_to')->nullable();
            $table->string('audience', 20)->default('all');       // all | new | app
            $table->unsignedBigInteger('audience_client_id')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        // Bonuses already given / claimed, so each is paid once per period.
        Schema::create('reward_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('player_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reward_rule_id')->constrained()->cascadeOnDelete();
            $table->string('period', 40);                         // 2026-12-03 | once | app:3 | game:7 | pb:7:2026-12-03
            $table->unsignedInteger('credits')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->unique(['player_id', 'reward_rule_id', 'period']);
        });

        // OTPs sent by an app (sign in, link account, confirm a conversion).
        Schema::create('otp_requests', function (Blueprint $table) {
            $table->id();
            $table->string('token', 40)->unique();
            $table->foreignId('api_client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('player_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('identifier', 150);
            $table->string('purpose', 20);                        // login | link | convert
            $table->string('app_request_id', 100)->nullable();    // id the app gave back
            $table->text('payload')->nullable();                  // json: conversion amount ...
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });

        // Credits turned into an app's coins. The rate is locked when the player asks.
        Schema::create('conversions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('player_id')->constrained()->cascadeOnDelete();
            $table->foreignId('api_client_id')->constrained()->cascadeOnDelete();
            $table->string('identifier', 150);
            $table->unsignedBigInteger('credits');
            $table->unsignedBigInteger('coins');
            $table->unsignedInteger('rate_credits');
            $table->unsignedInteger('rate_coins');
            $table->string('status', 20)->default('pending');     // pending | completed | failed
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->text('response')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
            $table->index(['player_id', 'created_at']);
        });

        // Simple key/value economy settings (daily cap, on/off switches...).
        Schema::create('economy_settings', function (Blueprint $table) {
            $table->string('key', 50)->primary();
            $table->string('value', 255)->nullable();
            $table->timestamps();
        });

        // Apps: how players sign in with them and how coins are sent to them.
        Schema::table('api_clients', function (Blueprint $table) {
            $table->string('identifier_label', 60)->default('Mobile number')->after('allowed_origins');
            $table->string('identifier_pattern', 150)->nullable()->after('identifier_label'); // regex, e.g. ^03[0-9]{9}$
            $table->string('app_url', 255)->nullable()->after('identifier_pattern');          // "Back to app" link
            $table->string('otp_send_url', 255)->nullable()->after('app_url');
            $table->string('otp_verify_url', 255)->nullable()->after('otp_send_url');
            $table->string('credit_url', 255)->nullable()->after('otp_verify_url');
            $table->string('app_secret', 80)->nullable()->after('credit_url');                // signs our calls to the app
            $table->boolean('handoff_enabled')->default(false)->after('app_secret');          // app may send logged-in players
            $table->boolean('login_enabled')->default(false)->after('handoff_enabled');       // "Sign in with this app"
            $table->boolean('convert_enabled')->default(false)->after('login_enabled');
            $table->string('coin_name', 40)->default('coins')->after('convert_enabled');
            $table->unsignedInteger('rate_credits')->default(100)->after('coin_name');        // 100 credits =
            $table->unsignedInteger('rate_coins')->default(10)->after('rate_credits');        // 10 coins
            $table->unsignedInteger('min_credits')->default(100)->after('rate_coins');
            $table->unsignedInteger('max_credits_day')->nullable()->after('min_credits');
            $table->boolean('otp_on_convert')->default(true)->after('max_credits_day');
        });

        // Per game earning switches
        Schema::table('games', function (Blueprint $table) {
            $table->boolean('earning_enabled')->default(true)->after('is_featured');
            $table->unsignedInteger('min_seconds')->nullable()->after('earning_enabled');     // empty = economy default
            $table->boolean('lower_is_better')->default(false)->after('min_seconds');         // time-based games
        });
    }

    public function down(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->dropColumn(['earning_enabled', 'min_seconds', 'lower_is_better']);
        });
        Schema::table('api_clients', function (Blueprint $table) {
            $table->dropColumn([
                'identifier_label', 'identifier_pattern', 'app_url', 'otp_send_url', 'otp_verify_url', 'credit_url',
                'app_secret', 'handoff_enabled', 'login_enabled', 'convert_enabled', 'coin_name', 'rate_credits',
                'rate_coins', 'min_credits', 'max_credits_day', 'otp_on_convert',
            ]);
        });
        Schema::dropIfExists('economy_settings');
        Schema::dropIfExists('conversions');
        Schema::dropIfExists('otp_requests');
        Schema::dropIfExists('reward_claims');
        Schema::dropIfExists('reward_rules');
        Schema::dropIfExists('play_sessions');
        Schema::dropIfExists('credit_transactions');
        Schema::dropIfExists('player_identities');
        Schema::dropIfExists('players');
    }
};
