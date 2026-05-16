<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Creates the `tasks` table per the design's ERD and Requirements 4.1,
     * 5.4, 7.5, and 8.6:
     *   - `id`                       : primary key
     *   - `project_id`               : FK -> projects.id, cascade on delete
     *                                  so deleting a project removes its tasks
     *                                  (Requirement 3.6).
     *   - `assignee_id`              : FK -> users.id, nullable, null on delete
     *                                  so deleting a Member nulls the
     *                                  assignment instead of cascading.
     *   - `title`                    : non-null string
     *   - `description`              : nullable text
     *   - `status`                   : ENUM, default `TODO`. The full state
     *                                  machine lives in the application layer;
     *                                  the Django sweep is the only writer
     *                                  that sets `OVERDUE`.
     *   - `priority`                 : ENUM, default `MEDIUM`.
     *   - `due_date`                 : DATE, UTC calendar date.
     *   - `overdue_transitioned_at`  : nullable timestamp written exclusively
     *                                  by the Django overdue sweep
     *                                  (Requirement 7.5).
     *   - timestamps
     *
     * Indexes:
     *   - (status, due_date) supports the Django sweep's predicate scan.
     *   - (assignee_id) supports the Member-scoped task list query.
     */
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')
                ->constrained('projects')
                ->cascadeOnDelete();
            $table->foreignId('assignee_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->enum('status', ['TODO', 'IN_PROGRESS', 'DONE', 'OVERDUE'])
                ->default('TODO');
            $table->enum('priority', ['LOW', 'MEDIUM', 'HIGH'])
                ->default('MEDIUM');
            $table->date('due_date');
            $table->timestamp('overdue_transitioned_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'due_date'], 'tasks_status_due_date_index');
            $table->index('assignee_id', 'tasks_assignee_id_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
