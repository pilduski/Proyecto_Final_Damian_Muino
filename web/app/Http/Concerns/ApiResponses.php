<?php

namespace App\Http\Concerns;

use Illuminate\Http\JsonResponse;

/**
 * Respuestas de la API siempre con la misma forma, para la app Android:
 * { "success": bool, "message": string|null, "data": mixed, "errors": object|null }
 */
trait ApiResponses
{
    protected function ok(mixed $data = null, ?string $message = null, int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    protected function fail(string $message, mixed $errors = null, int $status = 400): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
        ], $status);
    }
}
