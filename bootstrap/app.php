<?php

use App\Exceptions\BusinessRuleException;
use App\Support\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Spatie middleware aliases: permission:xxx protects routes by permission name
        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Always answer with JSON on api/* routes (never a redirect or an HTML page)
        $exceptions->shouldRenderJsonWhen(
            fn(Request $request, Throwable $e) => $request->is('api/*') || $request->expectsJson()
        );

        // A business rule was broken
        $exceptions->render(function (BusinessRuleException $e, Request $request) {
            if (!$request->is('api/*')) {
                return null;
            }

            return ApiResponse::error($e->getMessage(), $e->getErrorCode(), $e->getStatus(), $e->getDetails());
        });

        // Invalid input (FormRequest)
        $exceptions->render(function (ValidationException $e, Request $request) {
            if (!$request->is('api/*')) {
                return null;
            }

            return ApiResponse::error('The given data was invalid.', 'VALIDATION_ERROR', 422, $e->errors());
        });

        // Not logged in, or the token is missing / expired / invalid
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if (!$request->is('api/*')) {
                return null;
            }

            return ApiResponse::error('Unauthenticated.', 'UNAUTHENTICATED', 401);
        });

        // 403, 404, 405, 429 ...
        // Laravel converts AuthorizationException to 403 and ModelNotFoundException to 404
        // before this point, and Spatie's permission middleware also throws a 403.
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if (!$request->is('api/*')) {
                return null;
            }

            [$code, $message] = match ($e->getStatusCode()) {
                401 => ['UNAUTHENTICATED', 'Unauthenticated.'],
                403 => ['FORBIDDEN', 'This action is unauthorized.'],
                404 => ['NOT_FOUND', 'Resource not found.'],
                405 => ['METHOD_NOT_ALLOWED', 'Method not allowed.'],
                429 => ['TOO_MANY_REQUESTS', 'Too many requests.'],
                default => ['HTTP_ERROR', $e->getMessage() ?: 'HTTP error.'],
            };

            return ApiResponse::error($message, $code, $e->getStatusCode());
        });

        // Duplicate value that slipped past validation (MySQL / MariaDB error 1062)
        $exceptions->render(function (QueryException $e, Request $request) {
            if (!$request->is('api/*')) {
                return null;
            }

            if (($e->errorInfo[1] ?? null) === 1062) {
                return ApiResponse::error('This value already exists.', 'DUPLICATE_ENTRY', 409);
            }

            return null; // other database errors go to the generic handler below
        });

        // Anything else: 500 in the same JSON shape
        $exceptions->render(function (Throwable $e, Request $request) {
            if (!$request->is('api/*') || $e instanceof HttpResponseException) {
                return null;
            }

            $message = config('app.debug') ? $e->getMessage() : 'Server error.';

            return ApiResponse::error($message, 'SERVER_ERROR', 500);
        });
    })->create();
