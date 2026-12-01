<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained('games')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('path');                 // folder inside games_path, e.g. eon-dash/v3
            $table->string('upload_path');          // original zip in storage/app/private
            $table->boolean('single_file')->default(false);      // zip had only index.html
            $table->boolean('has_bridge_calls')->default(false); // game calls GameBridge.gameOver
            $table->unsignedInteger('file_count')->default(0);
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['game_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_versions');
    }
};
