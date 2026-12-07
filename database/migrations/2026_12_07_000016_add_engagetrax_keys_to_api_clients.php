<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| EngageTrax keys per app arcade, so ESL arcade players land on their ESL profile in EngageTrax.
|   etx_web_key    — website key (the script tag in the arcade pages)
|   etx_server_key — server key (secret, stored encrypted)
| Empty: the arcade uses TNZ Play's keys from .env (ENGAGETRAX_WEB_KEY / ENGAGETRAX_SERVER_KEY).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('api_clients', function (Blueprint $table) {
            $table->string('etx_web_key', 100)->nullable()->after('guest_minutes');
            $table->text('etx_server_key')->nullable()->after('etx_web_key');
        });
    }

    public function down(): void
    {
        Schema::table('api_clients', fn (Blueprint $table) => $table->dropColumn(['etx_web_key', 'etx_server_key']));
    }
};
