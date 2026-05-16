<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    /**
     * Handle an incoming request.
     *
     * Ensures the requester is authenticated AND has the `admin` role.
     * Returns a 401 envelope when no user is attached to the request and
     * a 403 envelope when an authenticated user has any role other than `admin`.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return ApiResponse::error('Authentication required.', 401);
        }

        if (($user->role ?? null) !== 'admin') {
            return ApiResponse::error('Insufficient permissions.', 403);
        }

        return $next($request);
    }
}
