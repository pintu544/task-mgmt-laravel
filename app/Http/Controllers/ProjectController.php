<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Models\Project;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * ProjectController — REST resource for the `projects` table.
 *
 * Routes wired in `routes/api.php` (task 5.4):
 *   - GET    /api/projects        (auth:sanctum)             → index()
 *   - POST   /api/projects        (auth:sanctum + admin)     → store()
 *   - GET    /api/projects/{id}   (auth:sanctum)             → show()
 *   - PUT    /api/projects/{id}   (auth:sanctum + admin)     → update()
 *   - DELETE /api/projects/{id}   (auth:sanctum + admin)     → destroy()
 *
 * Authorization split:
 *   - Admin-only writes (`store`, `update`, `destroy`) are gated by the
 *     {@see \App\Http\Middleware\EnsureAdmin} middleware applied at the route
 *     layer, so this controller does not duplicate that role check.
 *   - Read endpoints (`index`, `show`) are open to any authenticated user;
 *     the controller scopes the visible result set by role per Requirements
 *     2.5 / 2.6 / 5.1, and `show` delegates the single-project access decision
 *     to {@see \App\Policies\ProjectPolicy::view}.
 *
 * Eager-loading discipline (Requirement 9.6, Property 10):
 *   - `index` uses `withCount('tasks')` — 1 query for projects + 1 aggregate
 *     subquery for the task count, no N+1.
 *   - `show` uses `with(['tasks.assignee'])` — 1 project query + 1 tasks
 *     query + 1 assignees query, well within the 4-query bound.
 *
 * Every response is built via {@see ApiResponse} so the canonical envelope
 * `{ success, data, message, errors }` is preserved (Requirement 9.1).
 */
class ProjectController extends Controller
{
    /**
     * GET /api/projects — list projects visible to the requester.
     *
     * Admins receive every project in the database, each annotated with
     * `tasks_count` (Requirements 2.6, 3.3).
     *
     * Members receive only projects that contain at least one task assigned
     * to them, each annotated with the same `tasks_count`. The count is the
     * project's TOTAL task count — not a per-member count — to keep the field
     * semantics identical across roles (Requirement 2.5).
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Project::query()
            ->withCount('tasks')
            ->orderByDesc('created_at');

        if ($user->isMember()) {
            // Restrict to projects containing at least one task assigned to this member.
            $query->whereHas('tasks', fn ($q) => $q->where('assignee_id', $user->id));
        }

        return ApiResponse::ok($query->get());
    }

    /**
     * POST /api/projects — create a project (admin-only via EnsureAdmin).
     *
     * The owning Admin is taken from the authenticated request rather than
     * the payload, so a client cannot spoof project ownership (Requirement 3.1).
     */
    public function store(StoreProjectRequest $request): JsonResponse
    {
        $project = Project::create([
            'owner_id'    => $request->user()->id,
            'title'       => $request->validated('title'),
            'description' => $request->validated('description'),
        ]);

        return ApiResponse::created($project, 'Project created.');
    }

    /**
     * GET /api/projects/{id} — fetch a single project with its tasks.
     *
     * Members see only their own tasks within the project (the eager-load
     * closure filters tasks by `assignee_id`). The `assignee` relation is
     * eager-loaded on each task in a single query batch (Requirement 3.4,
     * Property 10).
     *
     * The single-project access check is delegated to ProjectPolicy@view,
     * which permits admins unconditionally and permits members only when
     * the project contains at least one task assigned to them.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        $project = Project::with([
            'tasks' => function ($q) use ($user) {
                $q->orderByDesc('created_at');
                if ($user->isMember()) {
                    // Members see only their own tasks within the project.
                    $q->where('assignee_id', $user->id);
                }
            },
            'tasks.assignee',
        ])->find($id);

        if ($project === null) {
            return ApiResponse::error('Project not found.', 404);
        }

        if (! $user->can('view', $project)) {
            return ApiResponse::error('Insufficient permissions.', 403);
        }

        return ApiResponse::ok($project);
    }

    /**
     * PUT /api/projects/{id} — update an existing project (admin-only).
     */
    public function update(UpdateProjectRequest $request, int $id): JsonResponse
    {
        $project = Project::find($id);

        if ($project === null) {
            return ApiResponse::error('Project not found.', 404);
        }

        $project->fill($request->validated())->save();

        return ApiResponse::ok($project, 'Project updated.');
    }

    /**
     * DELETE /api/projects/{id} — delete a project (admin-only).
     *
     * Tasks belonging to this project are removed by the database via the
     * `ON DELETE CASCADE` foreign key declared on `tasks.project_id`
     * (Requirement 3.6). The application does not iterate over tasks.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $project = Project::find($id);

        if ($project === null) {
            return ApiResponse::error('Project not found.', 404);
        }

        $project->delete();

        return ApiResponse::noContent('Project deleted.');
    }
}
