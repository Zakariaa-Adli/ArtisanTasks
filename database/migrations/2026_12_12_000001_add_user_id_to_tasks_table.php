<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add ownership to tasks.
     *
     * user_id is NULLABLE on purpose: tasks created before authentication
     * (Batch 6) have no owner. They are preserved unassigned — never
     * backfilled to an arbitrary user and never deleted. Unassigned tasks
     * are invisible/inaccessible to ordinary users because every query is
     * scoped to the authenticated user and the TaskPolicy requires
     * $task->user_id === $user->id. New tasks always receive the
     * authenticated user's id in TaskController@store.
     */
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable()
                ->after('id')
                ->constrained()
                ->nullOnDelete()
                ->index();
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
