<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Which game fields the games API sends to each app (thumbnail, banner, content_url, download_url...).
| NULL = everything (how it worked before). slug and name are always sent.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('api_clients', function (Blueprint $table) {
            $table->json('api_fields')->nullable()->after('all_games');
        });
    }

    public function down(): void
    {
        Schema::table('api_clients', fn (Blueprint $table) => $table->dropColumn('api_fields'));
    }
};
