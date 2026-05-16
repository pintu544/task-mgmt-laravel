<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * UserController — exposes the read-only Member listing used by the admin
 * task-creation form to populate its assignee dropdown (Requirement 4.4).
 *
 * The single endpoint here is intentionally narrow: it returns only users
 * whose role is `user` (Members), never Admins, because Admins are not valid
 * assignees for tasks. The route is wired in `routes/api.php` (task 6.5)
 * behind the `auth:sanctum` + `admin` middleware stack, so authorization is
 * enforced at the route layer and this controller may assume an authenticated
 * Admin caller.
 *
 * Routes wired in `routes/api.php`:
 *   - GET /api/users  (auth:sanctum, admin)  → index()
 */
class UserController extends Controller
{
    /**
     * List Member accounts for the assignment dropdown.
     *
     * Returns users whose role equals {@see User::ROLE_USER}, ordered by name
     * for a stable, human-friendly presentation in the UI. The column
     * projection (`id`, `name`, `email`, `role`) is deliberate: it omits the
     * `password` column at the SQL layer so that the hash never leaves the
     * database, providing defense in depth on top of the model's `$hidden`
     * attribute.
     *
     * Validates Requirement 4.4: an Admin task-creation form needs a list of
     * candidate Members; the form will reject any `assignee_id` that does not
     * appear in this list.
     */
    public function index(Request $request): JsonResponse
    {
        $members = User::query()
            ->where('role', User::ROLE_USER)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role']);

        return ApiResponse::ok($members);
    }
}
