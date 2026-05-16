<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Standard Laravel users table extended with a `role` ENUM column whose
     * values match the task-project-management-system spec (`admin` | `user`).
     * The default value is `user` so that any registration path that does not
     * explicitly set a role produces a Member account, in line with
     * Requirement 2.1 (every user account has exactly one role) and
     * Requirement 1.4 (registration creates a Member account).
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->enum('role', ['admin', 'user'])->default('user');
            $table->rememberToken();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
