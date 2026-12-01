<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // counters + featured flag on games
        Schema::table('games', function (Blueprint $table) {
            $table->boolean('is_featured')->default(false)->after('is_active');
            $table->unsignedBigInteger('plays_count')->default(0)->after('sort_order');
            $table->unsignedBigInteger('likes_count')->default(0)->after('plays_count');
        });

        // one row per visitor/user per liked game
        Schema::create('game_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained('games')->cascadeOnDelete();
            $table->string('visitor_id', 120);          // arcade cookie id, or "client{id}:{user_ref}" from an app
            $table->foreignId('api_client_id')->nullable()->constrained('api_clients')->nullOnDelete();
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->unique(['game_id', 'visitor_id']);
        });

        // plays per game per day (dashboard charts)
        Schema::create('game_play_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained('games')->cascadeOnDelete();
            $table->date('date');
            $table->unsignedInteger('plays')->default(0);

            $table->unique(['game_id', 'date']);
            $table->index('date');
        });

        // API access rules: all games, or only selected ones
        Schema::table('api_clients', function (Blueprint $table) {
            $table->boolean('all_games')->default(true)->after('allowed_origins');
        });

        Schema::create('api_client_game', function (Blueprint $table) {
            $table->foreignId('api_client_id')->constrained('api_clients')->cascadeOnDelete();
            $table->foreignId('game_id')->constrained('games')->cascadeOnDelete();

            $table->primary(['api_client_id', 'game_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_client_game');
        Schema::table('api_clients', fn (Blueprint $table) => $table->dropColumn('all_games'));
        Schema::dropIfExists('game_play_stats');
        Schema::dropIfExists('game_likes');
        Schema::table('games', fn (Blueprint $table) => $table->dropColumn(['is_featured', 'plays_count', 'likes_count']));
    }
};
