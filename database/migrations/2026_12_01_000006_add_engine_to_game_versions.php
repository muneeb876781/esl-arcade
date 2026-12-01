<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('game_versions', function (Blueprint $table) {
            $table->string('engine', 20)->default('html5')->after('path');    // html5 | unity
            $table->string('compression', 20)->nullable()->after('engine');   // Unity: gzip | brotli | fallback | none
        });
    }

    public function down(): void
    {
        Schema::table('game_versions', function (Blueprint $table) {
            $table->dropColumn(['engine', 'compression']);
        });
    }
};
