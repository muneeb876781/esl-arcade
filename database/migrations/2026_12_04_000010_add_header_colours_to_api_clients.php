<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// An app's arcade header: its own colour (ESL dark navy, ZVL lime green) and text colour.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('api_clients', function (Blueprint $table) {
            $table->string('theme_header', 7)->nullable()->after('theme_card');
            $table->string('theme_header_text', 7)->nullable()->after('theme_header');
        });
    }

    public function down(): void
    {
        Schema::table('api_clients', function (Blueprint $table) {
            $table->dropColumn(['theme_header', 'theme_header_text']);
        });
    }
};
