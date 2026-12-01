<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // plays per game per day PER APP (0 = public arcade)
        Schema::table('game_play_stats', function (Blueprint $table) {
            $table->unsignedBigInteger('api_client_id')->default(0)->after('date');
            $table->unique(['game_id', 'date', 'api_client_id'], 'game_play_stats_game_date_client_unique');
        });

        // old unique (game_id, date) is replaced by the one above
        Schema::table('game_play_stats', function (Blueprint $table) {
            $table->dropUnique(['game_id', 'date']);
            $table->index('api_client_id');
        });
    }

    public function down(): void
    {
        Schema::table('game_play_stats', function (Blueprint $table) {
            $table->dropIndex(['api_client_id']);
            $table->dropUnique('game_play_stats_game_date_client_unique');
            $table->dropColumn('api_client_id');
            $table->unique(['game_id', 'date']);
        });
    }
};
