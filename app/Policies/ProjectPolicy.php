<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class ProjectPolicy
{
    use HandlesAuthorization;

    /**
     * Any authenticated user may attempt to list projects. The controller
     * scopes which projects appear in the resulting collection.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * View a single project. Admins always see every project. Members are
     * permitted only when the project contains at least one task assigned
     * to them.
     */
    public function view(User $user, Project $project): bool
    {
        return $user->isAdmin()
            || $project->tasks()->where('assignee_id', $user->id)->exists();
    }

    /**
     * Only admins may create projects.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Only admins may update projects.
     */
    public function update(User $user, Project $project): bool
    {
        return $user->isAdmin();
    }

    /**
     * Only admins may delete projects (which cascades the project's tasks).
     */
    public function delete(User $user, Project $project): bool
    {
        return $user->isAdmin();
    }
}
