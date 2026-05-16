<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Throwable;

/**
 * AuthController — handles registration, login, logout, and the "current
 * authenticated user" endpoint.
 *
 * All responses are routed through {@see ApiResponse} so that the canonical
 * JSON envelope is preserved. Password values are never returned in any
 * response: the {@see User} model already declares `password` and
 * `remember_token` as hidden, but `makeHidden()` is still applied defensively
 * before serialization.
 *
 * Routes wired in `routes/api.php`:
 *   - POST /api/register  (public)         → register()
 *   - POST /api/login     (public)         → login()
 *   - POST /api/logout    (auth:sanctum)   → logout()
 *   - GET  /api/me        (auth:sanctum)   → me()
 */
class AuthController extends Controller
{
    /**
     * Register a new Member account.
     *
     * Wraps the user-creation step in a database transaction so that a failure
     * to hash the password (or any other write-time exception) rolls back the
     * insert. The {@see Hash::make()} call lives inside the transaction
     * specifically so that a hashing failure leaves the database untouched
     * (Requirement 1.7).
     *
     * On success the freshly issued Sanctum personal-access token is returned
     * alongside the user object, with the password and remember-token fields
     * stripped from the response (Requirement 1.6).
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        try {
            $user = DB::transaction(function () use ($request): User {
                return User::create([
                    'name'     => $request->validated('name'),
                    'email'    => $request->validated('email'),
                    'password' => Hash::make($request->validated('password')),
                    'role'     => User::ROLE_USER,
                ]);
            });
        } catch (Throwable $e) {
            report($e);

            return ApiResponse::error('Registration could not be completed.', 500);
        }

        $token = $user->createToken('api')->plainTextToken;

        return ApiResponse::created([
            'user'  => $user->makeHidden(['password', 'remember_token']),
            'token' => $token,
        ], 'Registration successful.');
    }

    /**
     * Authenticate an existing user with email + password.
     *
     * Delegates credential checking to Laravel's {@see Auth::attempt()}, which
     * compares the supplied plaintext password against the stored bcrypt hash.
     * On success a fresh Sanctum personal-access token is issued.
     *
     * Failure cases (unknown email or wrong password) are deliberately
     * collapsed into a single 401 envelope so that the API does not leak
     * which side of the credential pair was wrong (Requirements 1.2, 1.3).
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();

        if (! Auth::attempt($credentials)) {
            return ApiResponse::error('Invalid credentials.', 401);
        }

        /** @var User $user */
        $user = Auth::user();
        $token = $user->createToken('api')->plainTextToken;

        return ApiResponse::ok([
            'user'  => $user->makeHidden(['password', 'remember_token']),
            'token' => $token,
        ], 'Login successful.');
    }

    /**
     * Revoke the bearer token used for the current request.
     *
     * Looks up the Sanctum personal-access token attached to the authenticated
     * request and deletes it, which causes any subsequent request bearing the
     * same token to fail authentication (Requirements 1.8, 1.9).
     *
     * Returns the canonical "no content" envelope: HTTP 200 with `data: null`.
     */
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();

        if ($token !== null) {
            $token->delete();
        }

        return ApiResponse::noContent('Logout successful.');
    }

    /**
     * Return the currently authenticated user.
     *
     * The route is protected by `auth:sanctum`, so `$request->user()` is
     * guaranteed to be non-null here. Hidden attributes (`password`,
     * `remember_token`) are stripped defensively (Requirement 1.6, 1.9).
     */
    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return ApiResponse::ok([
            'user' => $user->makeHidden(['password', 'remember_token']),
        ]);
    }
}
