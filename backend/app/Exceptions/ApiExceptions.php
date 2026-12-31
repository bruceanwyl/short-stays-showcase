<?php

namespace App\Exceptions;

use App\Http\Resources\ErrorResource;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final class ApiExceptions
{
    /**
     * Map API exceptions to safe JSON while retaining status and response headers.
     */

    public static function register(Exceptions $exceptions): void
    {
        $exceptions->render(function (Throwable $error, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }
            $status = match (true) {
                $error instanceof ValidationException => 422,
                $error instanceof AuthenticationException => 401,
                $error instanceof HttpExceptionInterface => $error->getStatusCode(),
                default => 500
            };
            $message = match ($status) {
                500 => 'Unexpected server error.',
                404 => 'Not found.',
                403 => 'Forbidden.',
                default => $error->getMessage() ?: 'Invalid request.'
            };
            $body = ['message' => $message];
            if ($error instanceof ValidationException) {
                $body['errors'] = $error->errors();
            }

            return (new ErrorResource($body))->response()->setStatusCode($status)->withHeaders($error instanceof HttpExceptionInterface ? $error->getHeaders() : []);
        });
    }
}
