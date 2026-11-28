<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use App\Support\Http\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use App\Support\Exceptions\ConflictException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
        $middleware->statefulApi();
    })
    ->withExceptions(function (Exceptions $exceptions): void {

        $exceptions->shouldRenderJsonWhen(
            fn(Request $request, Throwable $exception): bool =>
            $request->is('api/*') || $request->expectsJson()
        );

        $exceptions->render(function (
            Throwable $exception,
            Request $request
        ) {
            if (! $request->is('api/*')) {
                return null;
            }

            // Validation errors
            if ($exception instanceof ValidationException) {
                return ApiResponse::error(
                    'The given data was invalid.',
                    422,
                    $exception->errors()
                );
            }

            // Authentication errors
            if ($exception instanceof AuthenticationException) {
                return ApiResponse::error(
                    'Unauthenticated.',
                    401
                );
            }

            // Authorization errors
            if ($exception instanceof AuthorizationException) {
                return ApiResponse::error(
                    'This action is unauthorized.',
                    403
                );
            }

            // Resource not found
            if (
                $exception instanceof NotFoundHttpException ||
                $exception instanceof ModelNotFoundException
            ) {
                return ApiResponse::error(
                    'Resource not found.',
                    404
                );
            }

            // Too many requests
            if ($exception instanceof TooManyRequestsHttpException) {
                return ApiResponse::error(
                    'Too many requests. Please try again later.',
                    429
                );
            }

            // Database constraint conflicts
            if ($exception instanceof QueryException) {
                $sqlState = $exception->errorInfo[0] ?? null;

                if (in_array($sqlState, ['23505', '23503', '23P01'], true)) {
                    return ApiResponse::error(
                        'The operation conflicts with existing data.',
                        409
                    );
                }
            }

            // Other HTTP exceptions
            if ($exception instanceof HttpExceptionInterface) {
                $status = $exception->getStatusCode();

                $message = match ($status) {
                    405 => 'The requested method is not allowed.',
                    429 => 'Too many requests. Please try again later.',
                    default => 'The request could not be processed.',
                };

                return ApiResponse::error($message, $status);
            }

            if ($exception instanceof ConflictException) {
                return ApiResponse::error(
                    $exception->getMessage(),
                    409
                );
            }
            
            // Unexpected exceptions
            return ApiResponse::error(
                'An unexpected server error occurred.',
                500
            );
        });
    })->create();
