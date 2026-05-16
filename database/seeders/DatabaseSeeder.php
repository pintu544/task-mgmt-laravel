<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * The seeded credentials are stable and safe to run repeatedly during
     * local Docker boots and hosted deploy restarts.
     */
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin User',
                'password' => Hash::make('Admin123!'),
                'role' => User::ROLE_ADMIN,
            ]
        );

        $member = User::updateOrCreate(
            ['email' => 'user@example.com'],
            [
                'name' => 'Test User',
                'password' => Hash::make('User1234!'),
                'role' => User::ROLE_USER,
            ]
        );

        $project = Project::updateOrCreate(
            ['title' => 'Demo Project'],
            [
                'owner_id' => $admin->id,
                'description' => 'Seeded project for live assignment testing.',
            ]
        );

        Task::firstOrCreate(
            [
                'project_id' => $project->id,
                'title' => 'Prepare task board',
            ],
            [
                'assignee_id' => $member->id,
                'description' => 'A normal member task for status updates.',
                'status' => Task::STATUS_TODO,
                'priority' => Task::PRIORITY_MEDIUM,
                'due_date' => now()->addWeek()->toDateString(),
            ]
        );

        Task::firstOrCreate(
            [
                'project_id' => $project->id,
                'title' => 'Review overdue workflow',
            ],
            [
                'assignee_id' => $member->id,
                'description' => 'Past-due task for the Django overdue sweep.',
                'status' => Task::STATUS_IN_PROGRESS,
                'priority' => Task::PRIORITY_HIGH,
                'due_date' => now()->subDay()->toDateString(),
            ]
        );
    }
}
