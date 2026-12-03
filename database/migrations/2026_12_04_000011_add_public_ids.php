<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

// Random public ids for URLs (/login/app/k3x9q2m7a1bc instead of /login/app/3).
return new class extends Migration
{
    private array $tables = ['players', 'api_clients', 'reward_rules'];

    public function up(): void
    {
        foreach ($this->tables as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('public_id', 16)->nullable()->unique()->after('id');
            });

            DB::table($name)->whereNull('public_id')->orderBy('id')->select('id')->chunkById(500, function ($rows) use ($name) {
                foreach ($rows as $row) {
                    DB::table($name)->where('id', $row->id)->update(['public_id' => Str::lower(Str::random(12))]);
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropUnique(['public_id']);
                $table->dropColumn('public_id');
            });
        }
    }
};
