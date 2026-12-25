<?php

namespace App\Traits;

use App\Helpers\ResponseHelper;
use Illuminate\Http\JsonResponse;

trait ApiResponse
{
    protected function successResponse(
        string $message,
        mixed $data = null,
        int $status = 200
    ): JsonResponse {
        return ResponseHelper::success($message, $data, $status);
    }

    protected function errorResponse(
        string $message,
        mixed $errors = null,
        int $status = 400
    ): JsonResponse {
        return ResponseHelper::error($message, $errors, $status);
    }
}
