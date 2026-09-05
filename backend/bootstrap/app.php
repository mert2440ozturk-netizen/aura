<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\LogApiActivity;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);

        $middleware->api(
            append: [
                LogApiActivity::class,
            ]
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            function (
                Request $request,
                \Throwable $exception
            ): bool {
                return $request->is('api/*')
                    || $request->expectsJson();
            }
        );

        $exceptions->render(
            function (
                AuthenticationException $exception,
                Request $request
            ) {
                if (! $request->is('api/*')) {
                    return null;
                }

                return response()->json([
                    'code' => 'AUTHENTICATION_REQUIRED',
                    'message' => 'Kimlik doğrulaması gereklidir.',
                ], 401);
            }
        );

        $exceptions->render(
            function (
                AuthorizationException $exception,
                Request $request
            ) {
                if (! $request->is('api/*')) {
                    return null;
                }

                return response()->json([
                    'code' => 'FORBIDDEN',
                    'message' => 'Bu işlem için yetkiniz bulunmuyor.',
                ], 403);
            }
        );

        $exceptions->render(
            function (
                ValidationException $exception,
                Request $request
            ) {
                if (! $request->is('api/*')) {
                    return null;
                }

                return response()->json([
                    'code' => 'VALIDATION_FAILED',
                    'message' => 'Gönderilen veriler geçersiz.',
                    'errors' => $exception->errors(),
                ], 422);
            }
        );

        $exceptions->render(
            function (
                ModelNotFoundException $exception,
                Request $request
            ) {
                if (! $request->is('api/*')) {
                    return null;
                }

                return response()->json([
                    'code' => 'RESOURCE_NOT_FOUND',
                    'message' => 'İstenen kaynak bulunamadı.',
                ], 404);
            }
        );

        $exceptions->render(
            function (
                HttpExceptionInterface $exception,
                Request $request
            ) {
                if (! $request->is('api/*')) {
                    return null;
                }

                $status = $exception->getStatusCode();

                $code = match ($status) {
                    401 => 'AUTHENTICATION_REQUIRED',
                    403 => 'FORBIDDEN',
                    404 => 'RESOURCE_NOT_FOUND',
                    405 => 'METHOD_NOT_ALLOWED',
                    409 => 'CONFLICT',
                    429 => 'RATE_LIMIT_EXCEEDED',
                    default => 'HTTP_ERROR',
                };

                $message = match ($status) {
                    401 => 'Kimlik doğrulaması gereklidir.',
                    403 => 'Bu işlem için yetkiniz bulunmuyor.',
                    404 => 'İstenen kaynak bulunamadı.',
                    405 => 'Bu HTTP metoduna izin verilmiyor.',
                    409 => 'İstek mevcut durumla çakışıyor.',
                    429 => 'Çok fazla istek gönderildi.',
                    default => 'İstek işlenemedi.',
                };

                return response()->json([
                    'code' => $code,
                    'message' => $message,
                ], $status);
            }
        );

        $exceptions->render(
            function (
                \Throwable $exception,
                Request $request
            ) {
                if (
                    ! $request->is('api/*')
                    || $exception instanceof HttpExceptionInterface
                    || $exception instanceof AuthenticationException
                    || $exception instanceof AuthorizationException
                    || $exception instanceof ValidationException
                    || $exception instanceof ModelNotFoundException
                ) {
                    return null;
                }

                return response()->json([
                    'code' => 'INTERNAL_SERVER_ERROR',
                    'message' => (
                    'Beklenmeyen bir sunucu hatası oluştu.'
                    ),
                ], 500);
            }
        );
    })
    ->create();
