<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Support\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * Application exception handler.
 *
 * Every JSON response emitted from the Laravel_API service — successful or
 * otherwise — must conform to the canonical envelope:
 *
 *     { "success": bool, "data": mixed|null, "message": string,
 *       "errors": array<string,string[]>|null }
 *
 * This handler intercepts every exception type that can bubble up from the
 * framework and rewrites it as that envelope via {@see ApiResponse}.
 *
 * Non-JSON requests (e.g. accidental browser navigation) fall through to
 * Laravel's default rendering. In practice the global `ForceJsonResponse`
 * middleware sets `Accept: application/json` on every API request, so the
 * JSON branch is the path that runs in production.
 */
class Handler extends ExceptionHandler
{
    /**
     * A list of exception types whose stack traces should not be reported.
     *
     * @var array<int, class-string<Throwable>>
     */
    protected $dontReport = [];

    /**
     * The list of the inputs that are never flashed to the session on
     * validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    /**
     * Render an exception into an HTTP response.
     *
     * For JSON requests this method short-circuits Laravel's default HTML
     * renderer and returns the canonical envelope. For non-JSON requests it
     * defers to the parent so that Laravel's developer error pages remain
     * available during local web debugging.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Throwable                $e
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function render($request, Throwable $e)
    {
        if ($request instanceof Request && $request->expectsJson()) {
            return $this->renderJsonEnvelope($request, $e);
        }

        return parent::render($request, $e);
    }

    /**
     * Translate a Throwable into the canonical JSON envelope response.
     *
     * The mapping below is in priority order: more specific exception types
     * are matched first so subclasses route to the correct status code.
     */
    protected function renderJsonEnvelope(Request $request, Throwable $e): JsonResponse
    {
        // 422 — Form Request / validator failure. The validator's per-field
        // messages flow through unchanged so the client can highlight inputs.
        if ($e instanceof ValidationException) {
            $message = $e->getMessage() !== ''
                ? $e->getMessage()
                : 'The given data was invalid.';

            return ApiResponse::error($message, 422, $e->errors());
        }

        // 401 — missing or invalid bearer token.
        if ($e instanceof AuthenticationException) {
            return ApiResponse::error('Authentication required.', 401);
        }

        // 403 — authenticated but not permitted. Both the policy-style
        // AuthorizationException and the Symfony AccessDeniedHttpException
        // (raised by middleware like EnsureAdmin) collapse to the same
        // envelope.
        if ($e instanceof AuthorizationException || $e instanceof AccessDeniedHttpException) {
            return ApiResponse::error('Insufficient permissions.', 403);
        }

        // 404 — implicit route-model binding miss or unknown route.
        if ($e instanceof ModelNotFoundException || $e instanceof NotFoundHttpException) {
            return ApiResponse::error('Resource not found.', 404);
        }

        // 405 — wrong HTTP verb on a known route.
        if ($e instanceof MethodNotAllowedHttpException) {
            return ApiResponse::error('Method not allowed.', 405);
        }

        // Any other HttpException (e.g. abort(429), abort(503)) — preserve
        // its declared status code and message rather than collapsing to 500.
        if ($e instanceof HttpException) {
            $message = $e->getMessage() !== '' ? $e->getMessage() : 'HTTP error.';

            return ApiResponse::error($message, $e->getStatusCode());
        }

        // 500 — fallback. Always log the original exception so the redacted
        // production response does not erase debugging signal.
        report($e);

        $message = app()->environment('production')
            ? 'An unexpected error occurred.'
            : ($e->getMessage() !== '' ? $e->getMessage() : 'An unexpected error occurred.');

        return ApiResponse::error($message, 500);
    }
}
