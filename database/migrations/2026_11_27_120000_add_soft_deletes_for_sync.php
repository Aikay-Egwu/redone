<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lets the delta sync endpoint report deletions instead of silently dropping
 * rows, which would leave stale copies on mobile devices forever.
 */
return new class extends Migration
{
    /**
     * @var array<int, string>
     */
    private array $tables = ['projects', 'teams', 'tasks', 'task_steps'];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->softDeletes();
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->dropSoftDeletes();
            });
        }
    }
};
