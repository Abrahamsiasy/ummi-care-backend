<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

class ApiResponse
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public static function ok(mixed $data, array $meta = [], int $status = 200): JsonResponse
    {
        return response()->json([
            'data' => $data,
            'meta' => $meta,
        ], $status);
    }

    /**
     * @param  array<string, mixed>  $errors
     * @param  array<string, mixed>  $extra
     */
    public static function error(string $message, int $status, array $errors = [], array $extra = []): JsonResponse
    {
        return response()->json(array_merge([
            'message' => $message,
            'errors' => $errors,
        ], $extra), $status);
    }
}
