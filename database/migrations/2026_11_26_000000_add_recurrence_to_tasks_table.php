<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->string('recurrence_rule')->nullable()->after('status');
            $table->foreignId('recurrence_parent_id')
                ->nullable()
                ->after('recurrence_rule')
                ->constrained('tasks')
                ->nullOnDelete();

            // My Day slices the visible tasks by status and due date.
            $table->index(['status', 'expected_date']);
            $table->index('reminder_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropIndex(['status', 'expected_date']);
            $table->dropIndex(['reminder_at']);
            $table->dropConstrainedForeignId('recurrence_parent_id');
            $table->dropColumn('recurrence_rule');
        });
    }
};
