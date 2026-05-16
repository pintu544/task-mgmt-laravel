<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Forces every incoming request to be treated as a JSON request.
 *
 * Laravel's default behaviour falls back to HTML error pages (e.g. the
 * Whoops debug page or the generic error views) whenever the request's
 * `Accept` header does not include `application/json`. The API for this
 * project is JSON-only and every response — including errors — must be
 * rendered through the JSON envelope. Setting the `Accept` header here,
 * before the framework dispatches the request, guarantees that the
 * exception handler always selects the JSON renderer.
 */
class ForceJsonResponse
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): \Symfony\Component\HttpFoundation\Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}
