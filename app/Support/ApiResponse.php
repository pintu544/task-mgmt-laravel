<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\JsonResponse;

/**
 * ApiResponse — the single helper used for every JSON response emitted by the
 * Laravel_API service.
 *
 * Every response (success or error) conforms to the canonical envelope shape
 * shared with the Django_Overdue_Service:
 *
 *     {
 *         "success": bool,                       // true iff HTTP status is 2xx
 *         "data":    mixed|null,                 // payload on success, null on error
 *         "message": string,                     // human-readable summary
 *         "errors":  array<string, string[]>|null // populated for validation errors only
 *     }
 *
 * Controllers, middleware, and the exception handler MUST route every JSON
 * response through this class so that no endpoint can drift from the contract.
 *
 * This class is `final` and exposes only static methods; it is never
 * instantiated.
 */
final class ApiResponse
{
    /**
     * Build a successful JSON envelope.
     *
     * @param  mixed   $data    The payload to return; `null` for empty bodies.
     * @param  string  $message Optional human-readable summary.
     * @param  int     $status  HTTP status code (defaults to 200).
     */
    public static function ok(mixed $data = null, string $message = '', int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => $data,
            'message' => $message,
            'errors'  => null,
        ], $status);
    }

    /**
     * Convenience wrapper for resource creation (HTTP 201).
     */
    public static function created(mixed $data = null, string $message = ''): JsonResponse
    {
        return self::ok($data, $message, 201);
    }

    /**
     * Convenience wrapper for endpoints whose `data` is `null` (e.g. delete and
     * logout responses). Returns HTTP 200 with `data: null`.
     */
    public static function noContent(string $message = ''): JsonResponse
    {
        return self::ok(null, $message, 200);
    }

    /**
     * Build an error JSON envelope.
     *
     * @param  string                              $message Human-readable summary.
     * @param  int                                 $status  HTTP status code (4xx or 5xx).
     * @param  array<string, array<int, string>>|null $errors  Field-keyed validation errors, or null.
     */
    public static function error(string $message, int $status, ?array $errors = null): JsonResponse
    {
        return response()->json([
            'success' => false,
            'data'    => null,
            'message' => $message,
            'errors'  => $errors,
        ], $status);
    }
}
