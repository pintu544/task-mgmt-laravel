<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Creates the `projects` table per the design's ERD:
     *   - `id`           : primary key
     *   - `owner_id`     : FK -> users.id (the Admin who created the project)
     *   - `title`        : non-null string
     *   - `description`  : nullable text
     *   - timestamps
     *
     * Deleting the owning user cascades the project away. Tasks belonging to
     * the project are removed via the FK on the `tasks` table (see the tasks
     * migration), satisfying Requirement 3.6 (project deletion removes all of
     * its tasks).
     */
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
