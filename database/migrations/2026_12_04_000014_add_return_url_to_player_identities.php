<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Each player's own link back into their app (sent by the app at handoff, e.g. https://jazzesl.com.pk/?a=...).
// Used by "Open Jazz ESL" after a conversion.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('player_identities', function (Blueprint $table) {
            $table->string('return_url', 500)->nullable()->after('identifier');
        });
    }

    public function down(): void
    {
        Schema::table('player_identities', fn (Blueprint $table) => $table->dropColumn('return_url'));
    }
};
