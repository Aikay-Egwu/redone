<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Private addresses (`tasks+{token}@domain`) that inbound email is routed to.
 *
 * A token on a user captures personal tasks; a token on a project files the
 * task into that project.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('ingest_token', 64)->nullable()->unique()->after('email');
        });

        Schema::table('projects', function (Blueprint $table): void {
            $table->string('ingest_token', 64)->nullable()->unique()->after('name');
        });

        $this->backfill('users');
        $this->backfill('projects');
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['ingest_token']);
            $table->dropColumn('ingest_token');
        });

        Schema::table('projects', function (Blueprint $table): void {
            $table->dropUnique(['ingest_token']);
            $table->dropColumn('ingest_token');
        });
    }

    private function backfill(string $table): void
    {
        foreach (DB::table($table)->whereNull('ingest_token')->orderBy('id')->pluck('id') as $id) {
            DB::table($table)->where('id', (int) $id)->update([
                'ingest_token' => Str::random(48),
            ]);
        }
    }
};
