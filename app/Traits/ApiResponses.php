<?php

namespace App\Traits;

trait ApiResponses
{
    /**
     * Return a standardized success JSON response.
     *
     * @param mixed $data
     * @param string|null $message
     * @param int $code
     * @return \Illuminate\Http\JsonResponse
     */
    protected function successResponse($data, $message = null, $code = 200)
    {
        return response()->json([
            'status' => 'success',
            'message' => $message,
            'data' => $data,
        ], $code);
    }

    /**
     * Return a standardized error JSON response.
     *
     * @param string $message
     * @param int $code
     * @param array $details
     * @return \Illuminate\Http\JsonResponse
     */
    protected function errorResponse($message, $code, $details = [])
    {
        return response()->json([
            'status' => 'error',
            'message' => $message,
            'errors' => $details,
        ], $code);
    }
}
