<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Symfony\Component\HttpFoundation\Response;

/**
 * Provides a single, consistent JSON envelope for every API response.
 *
 * Every payload — success or failure — exposes the same three keys
 * (message, data, errors) so clients can parse responses uniformly.
 */
trait ApiResponses
{
    /**
     * Return a successful response containing a single resource or value.
     */
    protected function successResponse(
        mixed $data = null,
        string $message = '',
        int $status = Response::HTTP_OK
    ): JsonResponse {
        return response()->json([
            'message' => $message,
            'data' => $data,
            'errors' => null,
        ], $status);
    }

    /**
     * Return a successful response for a paginated resource collection.
     *
     * Flattens Laravel's nested paginator payload so the records sit directly
     * under `data`, with pagination details promoted to `meta` and `links`.
     */
    protected function paginatedResponse(
        ResourceCollection $collection,
        string $message = '',
        int $status = Response::HTTP_OK
    ): JsonResponse {
        $payload = $collection->response()->getData(true);

        return response()->json([
            'message' => $message,
            'data' => $payload['data'],
            'meta' => $payload['meta'] ?? null,
            'links' => $payload['links'] ?? null,
            'errors' => null,
        ], $status);
    }

    /**
     * Return a failed response.
     *
     * @param  array<string, array<int, string>>  $errors
     */
    protected function errorResponse(
        string $message,
        array $errors = [],
        int $status = Response::HTTP_BAD_REQUEST
    ): JsonResponse {
        return response()->json([
            'message' => $message,
            'data' => null,
            'errors' => $errors ?: null,
        ], $status);
    }
}
