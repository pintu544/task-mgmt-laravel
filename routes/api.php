<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Routes for the Task & Project Management System (Laravel half).
|
| Conventions:
| - The `ForceJsonResponse` middleware is applied globally in
|   `App\Http\Kernel::$middleware`, so every route in this file responds
|   with JSON even on framework-level errors.
| - The `auth:sanctum` guard validates Sanctum personal-access tokens.
| - The `admin` middleware alias points at `App\Http\Middleware\EnsureAdmin`
|   (registered in `App\Http\Kernel::$middlewareAliases`) and returns a 403
|   envelope when the authenticated user does not have role `admin`.
| - Routes use explicit `{id}` parameters with `->whereNumber('id')` rather
|   than `Route::apiResource(...)` so that the controllers' existing method
|   signatures (which take a plain `int $id` rather than a model binding)
|   line up exactly, and so the additional
|   `PATCH /tasks/{id}/status` route does not collide with the implicit
|   resource routing.
|
*/

// ---------------------------------------------------------------
// Public routes (no authentication required)
// ---------------------------------------------------------------
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// ---------------------------------------------------------------
// Protected routes (Sanctum bearer token required)
// ---------------------------------------------------------------
Route::middleware('auth:sanctum')->group(function () {
    // --- Auth -----------------------------------------------------
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // --- Members listing (admin only) -----------------------------
    // Used by the admin task-creation form to populate the assignee
    // dropdown. Members never need this endpoint.
    Route::middleware('admin')->group(function () {
        Route::get('/users', [UserController::class, 'index']);
    });

    // --- Projects -------------------------------------------------
    // Reads are open to any authenticated user; the controller filters
    // results by role (admins see everything, members only see projects
    // containing at least one task assigned to them). Writes are
    // admin-only.
    Route::get('/projects', [ProjectController::class, 'index']);
    Route::get('/projects/{id}', [ProjectController::class, 'show'])
        ->whereNumber('id');

    Route::middleware('admin')->group(function () {
        Route::post('/projects', [ProjectController::class, 'store']);
        Route::put('/projects/{id}', [ProjectController::class, 'update'])
            ->whereNumber('id');
        Route::delete('/projects/{id}', [ProjectController::class, 'destroy'])
            ->whereNumber('id');
    });

    // --- Tasks ----------------------------------------------------
    // Reads are open to any authenticated user; the controller scopes
    // results to the caller's own tasks for members. The dedicated
    // status route is open to any authenticated user — the controller
    // and `TaskPolicy` together enforce that members can only mutate
    // their own tasks and that overdue rules are respected. Full CRUD
    // (create/replace/delete) is admin-only.
    Route::get('/tasks', [TaskController::class, 'index']);
    Route::get('/tasks/{id}', [TaskController::class, 'show'])
        ->whereNumber('id');
    Route::patch('/tasks/{id}/status', [TaskController::class, 'updateStatus'])
        ->whereNumber('id');

    Route::middleware('admin')->group(function () {
        Route::post('/tasks', [TaskController::class, 'store']);
        Route::put('/tasks/{id}', [TaskController::class, 'update'])
            ->whereNumber('id');
        Route::delete('/tasks/{id}', [TaskController::class, 'destroy'])
            ->whereNumber('id');
    });
});
