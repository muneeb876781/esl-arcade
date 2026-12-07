<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Per app:
|   signup_url    — the app's own sign-up / sign-in page. "Sign in" in its arcade goes there;
|                   the app signs the player in and sends them back with the handoff API.
|   guest_mode    — free: guests play freely
|                   timed: guests play guest_minutes a day, then are asked to sign up
|                   gate: guests are asked to sign up as soon as they open anything
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('api_clients', function (Blueprint $table) {
            $table->string('signup_url', 500)->nullable()->after('app_url');
            $table->string('guest_mode', 10)->default('free')->after('session_only');
            $table->unsignedSmallInteger('guest_minutes')->default(5)->after('guest_mode');
        });
    }

    public function down(): void
    {
        Schema::table('api_clients', fn (Blueprint $table) => $table->dropColumn(['signup_url', 'guest_mode', 'guest_minutes']));
    }
};
