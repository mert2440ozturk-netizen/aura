<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\AiUsageTracker;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class LogApiActivity
{
    public function __construct(
        private readonly AiUsageTracker $aiUsageTracker
    ) {}

    /**
     * @param Closure(Request): Response $next
     */
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $activityEnabled = (bool) config(
            'observability.activity_logging_enabled',
            true
        );

        $aiTrackingEnabled = (bool) config(
            'observability.ai_usage_tracking_enabled',
            true
        );

        if (! $activityEnabled && ! $aiTrackingEnabled) {
            return $next($request);
        }

        $requestId = (string) (
        $request->header('X-Request-ID')
            ?: Str::uuid()
        );

        try {
            $response = $next($request);
        } catch (\Throwable $exception) {
            if ($activityEnabled) {
                $this->writeActivityLog(
                    $request,
                    $this->exceptionStatus($exception),
                    $requestId,
                    $exception
                );
            }

            throw $exception;
        }

        $response->headers->set(
            'X-Request-ID',
            $requestId
        );

        if ($activityEnabled) {
            $this->writeActivityLog(
                $request,
                $response->getStatusCode(),
                $requestId
            );
        }

        if (
            $aiTrackingEnabled
            && $response->getStatusCode() < 400
        ) {
            $this->trackAiUsage(
                $request,
                $response,
                $requestId
            );
        }

        return $response;
    }

    private function writeActivityLog(
        Request $request,
        int $responseStatus,
        string $requestId,
        ?\Throwable $exception = null
    ): void {
        try {
            [
                $resourceType,
                $resourceId,
            ] = $this->resolveResource($request);

            $user = $request->user();

            if (
                ! $user
                && $request->is('api/login')
                && $responseStatus < 400
            ) {
                $user = $this->resolveLoginUser($request);
            }

            $context = [
                'request_id' => $requestId,
                'query_keys' => array_keys(
                    $request->query()
                ),
            ];

            if ($exception) {
                $context['exception'] = class_basename(
                    $exception
                );
            }

            ActivityLog::create([
                'user_id' => $user?->id,
                'event' => $this->resolveEvent(
                    $request,
                    $responseStatus
                ),
                'status' => $responseStatus < 400
                    ? 'success'
                    : 'failure',
                'method' => $request->method(),
                'path' => $request->path(),
                'resource_type' => $resourceType,
                'resource_id' => $resourceId,
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit(
                    (string) $request->userAgent(),
                    1000,
                    ''
                ),
                'response_status' => $responseStatus,
                'context' => $context,
            ]);
        } catch (\Throwable $loggingException) {
            Log::error('activity_log_write_failed', [
                'exception' => get_class(
                    $loggingException
                ),
                'message' => $loggingException->getMessage(),
                'path' => $request->path(),
            ]);
        }
    }

    private function trackAiUsage(
        Request $request,
        Response $response,
        string $requestId
    ): void {
        $feature = null;
        $input = '';

        if (
            $request->is(
                'api/conversations/*/messages'
            )
        ) {
            $feature = 'rag_answer';
            $input = (string) $request->input(
                'message',
                ''
            );
        } elseif (
            $request->is(
                'api/websites/*/cross-analysis'
            )
        ) {
            $feature = 'cross_analysis';
            $input = json_encode(
                $request->except([
                    'password',
                    'password_confirmation',
                    'token',
                ]),
                JSON_UNESCAPED_UNICODE
            ) ?: '';
        }

        if ($feature === null) {
            return;
        }

        try {
            $payload = $this->decodeResponse($response);

            $output = $feature === 'rag_answer'
                ? (string) data_get(
                    $payload,
                    'assistant_message.content',
                    ''
                )
                : (json_encode(
                    $payload,
                    JSON_UNESCAPED_UNICODE
                ) ?: '');

            $model = data_get($payload, 'model');

            $this->aiUsageTracker->track(
                $request->user(),
                $feature,
                $input,
                $output,
                is_string($model) ? $model : null,
                [
                    'request_id' => $requestId,
                    'path' => $request->path(),
                ]
            );
        } catch (\Throwable $trackingException) {
            Log::error('ai_usage_tracking_failed', [
                'exception' => get_class(
                    $trackingException
                ),
                'message' => $trackingException->getMessage(),
                'path' => $request->path(),
            ]);
        }
    }

    private function resolveLoginUser(
        Request $request
    ): ?User {
        $email = $request->input('email');

        if (! is_string($email)) {
            return null;
        }

        return User::where('email', $email)->first();
    }

    private function resolveEvent(
        Request $request,
        int $responseStatus
    ): string {
        if ($request->is('api/login')) {
            return $responseStatus < 400
                ? 'auth.login'
                : 'auth.login_failed';
        }

        if ($request->is('api/logout')) {
            return 'auth.logout';
        }

        if (
            $request->is('api/documents')
            && $request->isMethod('post')
        ) {
            return 'document.upload';
        }

        if (
            $request->is(
                'api/conversations/*/messages'
            )
        ) {
            return 'ai.rag_request';
        }

        if (
            $request->is(
                'api/websites/*/cross-analysis'
            )
        ) {
            return 'ai.cross_analysis';
        }

        if (
            $request->is('api/websites/*/scan')
            && $request->isMethod('post')
        ) {
            return 'website.scan';
        }

        if (in_array($responseStatus, [401, 403], true)) {
            return 'authorization.denied';
        }

        if ($responseStatus >= 400) {
            return 'api.error';
        }

        return 'api.request';
    }

    /**
     * @return array{0: ?string, 1: ?int}
     */
    private function resolveResource(
        Request $request
    ): array {
        $parameters = [
            'document',
            'website',
            'scan',
            'conversation',
            'user',
            'department',
            'role',
        ];

        foreach ($parameters as $parameter) {
            $value = $request->route($parameter);

            if ($value === null) {
                continue;
            }

            if ($value instanceof Model) {
                return [
                    $parameter,
                    (int) $value->getKey(),
                ];
            }

            if (is_numeric($value)) {
                return [
                    $parameter,
                    (int) $value,
                ];
            }
        }

        return [null, null];
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeResponse(
        Response $response
    ): array {
        $decoded = json_decode(
            (string) $response->getContent(),
            true
        );

        return is_array($decoded)
            ? $decoded
            : [];
    }

    private function exceptionStatus(
        \Throwable $exception
    ): int {
        return match (true) {
            $exception instanceof AuthenticationException => 401,
            $exception instanceof AuthorizationException => 403,
            $exception instanceof ModelNotFoundException => 404,
            $exception instanceof ValidationException => 422,
            $exception instanceof HttpExceptionInterface => (
            $exception->getStatusCode()
            ),
            default => 500,
        };
    }
}
