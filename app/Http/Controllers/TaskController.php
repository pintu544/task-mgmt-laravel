<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Requests\UpdateTaskStatusRequest;
use App\Models\Task;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * TaskController — task CRUD and the non-overdue half of the status state
 * machine.
 *
 * Routing responsibilities (wired in `routes/api.php`):
 *   - GET    /api/tasks               → index()
 *   - GET    /api/tasks/{id}          → show()
 *   - POST   /api/tasks               → store()        (Admin only)
 *   - PUT    /api/tasks/{id}          → update()       (Admin only)
 *   - DELETE /api/tasks/{id}          → destroy()      (Admin only)
 *   - PATCH  /api/tasks/{id}/status   → updateStatus() (Admin OR assignee)
 *
 * Role-based filtering and authorization are split across three layers:
 *   1. Route middleware (`auth:sanctum` + `EnsureAdmin` for write routes).
 *   2. {@see \App\Policies\TaskPolicy} for per-resource view/updateStatus
 *      checks (Admin OR assignee).
 *   3. This controller for the overdue state-machine rejection rules
 *      (Requirements 6.2 / 6.3 / 6.5), which depend on the persisted task
 *      state and the actor's role together.
 *
 * Eager-loading: every read endpoint preloads the relations it serializes
 * (`assignee` on the list, `project` + `assignee` on detail) so query counts
 * stay within Property 10's 4-query budget regardless of result-set size.
 *
 * Status writes from Laravel never set `status = 'OVERDUE'`. Only the
 * Django sweep may transition into OVERDUE (Requirement 7.1, 7.5;
 * Property 6). The {@see UpdateTaskStatusRequest} excludes `OVERDUE` from
 * its allow-list, and {@see self::updateStatus()} additionally rejects it
 * as a defense-in-depth measure.
 */
class TaskController extends Controller
{
    /**
     * List tasks visible to the authenticated user.
     *
     * Admins see every task in the database; Members see only the tasks
     * where they are the assignee (Requirements 2.4, 5.1; Property 4).
     *
     * The `assignee` relation is eager-loaded in a single batched query so
     * the endpoint runs at most two SQL statements regardless of how many
     * tasks are returned (Requirement 9.6, Property 10).
     */
    public function index(Request $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $query = Task::query()->with('assignee')->orderByDesc('created_at');

        if ($user->isMember()) {
            $query->where('assignee_id', $user->id);
        }

        return ApiResponse::ok($query->get());
    }

    /**
     * Return a single task with its project and assignee preloaded.
     *
     * Authorization is delegated to {@see \App\Policies\TaskPolicy::view()},
     * which permits Admins and the assignee only. Non-assignee Members
     * receive a 403 envelope (Requirements 2.4, 5.2, 5.3, 6.5;
     * Property 5).
     *
     * Two relations are eager-loaded so the response carries the project
     * and assignee in a single, deterministic query budget (Property 10).
     */
    public function show(Request $request, int $id): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $task = Task::with(['project', 'assignee'])->find($id);

        if ($task === null) {
            return ApiResponse::error('Task not found.', 404);
        }

        if (! $user->can('view', $task)) {
            return ApiResponse::error('Insufficient permissions.', 403);
        }

        return ApiResponse::ok($task);
    }

    /**
     * Create a new task.
     *
     * Validation (project existence, assignee role, priority enum, due
     * date, etc.) is handled by {@see StoreTaskRequest}. Admin-only
     * authorization is enforced by route middleware
     * ({@see \App\Http\Middleware\EnsureAdmin}).
     *
     * The initial `status` is always `TODO` regardless of any value the
     * client may attempt to send: only the Django sweep ever writes
     * `OVERDUE`, and the other statuses are reachable through
     * {@see self::updateStatus()} after creation (Requirements 4.1, 6.1).
     */
    public function store(StoreTaskRequest $request): JsonResponse
    {
        $task = Task::create(array_merge($request->validated(), [
            'status' => Task::STATUS_TODO,
        ]));

        return ApiResponse::created($task->load('assignee'), 'Task created.');
    }

    /**
     * Update the editable fields of an existing task.
     *
     * The Form Request prohibits `project_id` (tasks are not moved
     * between projects via this endpoint) and rejects any `status`
     * change here — status mutations go through
     * {@see self::updateStatus()} so the state-machine rules can be
     * applied. Admin-only access is enforced upstream by route
     * middleware (Requirements 4.6, 4.7).
     */
    public function update(UpdateTaskRequest $request, int $id): JsonResponse
    {
        $task = Task::find($id);

        if ($task === null) {
            return ApiResponse::error('Task not found.', 404);
        }

        $task->fill($request->validated())->save();

        return ApiResponse::ok($task->load('assignee'), 'Task updated.');
    }

    /**
     * Delete a task.
     *
     * Admin-only via route middleware. Returns the canonical "no content"
     * envelope (HTTP 200 with `data: null`) so it stays uniform with the
     * rest of the API.
     */
    public function destroy(int $id): JsonResponse
    {
        $task = Task::find($id);

        if ($task === null) {
            return ApiResponse::error('Task not found.', 404);
        }

        $task->delete();

        return ApiResponse::noContent('Task deleted.');
    }

    /**
     * Transition a task's status (TODO ⇄ IN_PROGRESS, → DONE).
     *
     * Authorization is delegated to
     * {@see \App\Policies\TaskPolicy::updateStatus()} (Admin OR the
     * assignee), which produces the 403 outcome required by
     * Requirement 6.5 / Property 5 for non-owner Members.
     *
     * The remaining rejection rules are enforced here because they
     * depend on the persisted status of the task:
     *
     *   - OVERDUE → IN_PROGRESS is forbidden for *every* actor and
     *     returns 422 (Requirement 6.2; Property 6).
     *   - Any other transition out of OVERDUE is permitted only for
     *     Admins; Members receive 403 (Requirement 6.3; Property 6).
     *     In practice Laravel never transitions OVERDUE → DONE itself
     *     (that path lives in the Django service), but the 403 response
     *     to a Member targeting an overdue task is required uniformly.
     *   - DONE is terminal: no actor may move a DONE task to a
     *     different status (Property 6, "DONE → anything" row).
     *   - `status = 'OVERDUE'` is never written by Laravel. The Form
     *     Request already excludes it from the allow-list; this method
     *     re-asserts the rule as defense in depth (Requirement 7.1,
     *     7.5; Property 6).
     */
    public function updateStatus(UpdateTaskStatusRequest $request, int $id): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $task = Task::find($id);

        if ($task === null) {
            return ApiResponse::error('Task not found.', 404);
        }

        if (! $user->can('updateStatus', $task)) {
            return ApiResponse::error('Insufficient permissions.', 403);
        }

        $target = $request->validated('status');

        // Overdue state-machine rules enforced by Laravel for non-Django paths.
        if ($task->status === Task::STATUS_OVERDUE) {
            if ($target === Task::STATUS_IN_PROGRESS) {
                return ApiResponse::error(
                    'Overdue tasks cannot move back to in progress.',
                    422
                );
            }

            if ($target === Task::STATUS_TODO) {
                return ApiResponse::error(
                    'Overdue tasks cannot revert to TODO; close the task or contact an Admin.',
                    422
                );
            }

            // The only valid user-initiated transition out of OVERDUE is
            // closing it as DONE, and that action is Admin-only.
            if (! $user->isAdmin()) {
                return ApiResponse::error(
                    'Only Admins may close overdue tasks.',
                    403
                );
            }
        }

        // DONE is terminal — Laravel never modifies a task already in DONE.
        if ($task->status === Task::STATUS_DONE && $target !== Task::STATUS_DONE) {
            return ApiResponse::error(
                'Done is terminal; status cannot be changed once a task is marked DONE.',
                422
            );
        }

        // Laravel never sets status='OVERDUE' (Form Request already rejects it,
        // but defend in depth).
        if ($target === Task::STATUS_OVERDUE) {
            return ApiResponse::error(
                'Only the overdue sweep may set status to OVERDUE.',
                422
            );
        }

        $task->status = $target;
        $task->save();

        return ApiResponse::ok($task->load('assignee'), 'Task status updated.');
    }
}
