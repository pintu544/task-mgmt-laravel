<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization rules for Task resources.
 *
 * Maps directly to Requirements 2.4, 5.1, 5.2, 5.3, 6.5:
 *  - Admins can view, create, update, delete, and update status of any task.
 *  - Members can view and update the status of tasks where they are the assignee.
 *  - Members cannot create, update (full edit), or delete tasks.
 */
class TaskPolicy
{
    use HandlesAuthorization;

    /**
     * Any authenticated user may list tasks; the controller scopes results
     * by role (Admins see all, Members see only their own assigned tasks).
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * View a single task: Admin OR Member who is the assignee.
     */
    public function view(User $user, Task $task): bool
    {
        return $user->isAdmin() || $task->assignee_id === $user->id;
    }

    /**
     * Create tasks: Admin only.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Full update of a task (title, description, priority, due date, assignee):
     * Admin only.
     */
    public function update(User $user, Task $task): bool
    {
        return $user->isAdmin();
    }

    /**
     * Update a task's status only: Admin OR Member who is the assignee.
     * The controller / Form Request still enforces the state-machine rules
     * (e.g. rejecting OVERDUE -> IN_PROGRESS for any actor).
     */
    public function updateStatus(User $user, Task $task): bool
    {
        return $user->isAdmin() || $task->assignee_id === $user->id;
    }

    /**
     * Delete a task: Admin only.
     */
    public function delete(User $user, Task $task): bool
    {
        return $user->isAdmin();
    }
}
