<?php

declare(strict_types=1);

namespace App\Modules\Support\Exceptions;

use App\Modules\Support\Enums\ErrorCode;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Throwable;

/**
 * The central error renderer (S05 4.5), wired in bootstrap/app.php.
 *
 * JSON (fetch/XHR) responses always follow the contract
 * { error: { code, message, fields, meta, error_id } }; HTML
 * responses redirect back with $errors for form failures and show
 * the branded error pages otherwise. Exceptions, stack traces, SQL
 * and file paths never reach the user when APP_DEBUG=false — only
 * the error_id does.
 */
final class ErrorRenderer
{
    public function render(Throwable $e, Request $request): ?Response
    {
        if ($e instanceof Responsable) {
            return null; // the exception owns its own response
        }

        // Unexpected throwables: in debug mode the framework's error
        // page shows everything; behind the flag we produce the
        // branded 500 with a fresh error_id.
        if ($this->isServerError($e)) {
            if (config('app.debug')) {
                return null;
            }

            $errorId = (string) Str::ulid();

            $this->logServerError($e, $errorId);

            return $this->wantsJson($request)
                ? $this->json(500, ErrorCode::ServerError, (string) __('errors.SERVER_ERROR', ['error_id' => $errorId]), errorId: $errorId)
                : response()->view('errors.500', ['errorId' => $errorId], 500);
        }

        return $this->wantsJson($request)
            ? $this->renderJson($e)
            : $this->renderHtml($e);
    }

    private function wantsJson(Request $request): bool
    {
        return $request->expectsJson() || $request->header('X-Requested-With') !== null;
    }

    // ------------------------------------------------------------------
    // JSON contract
    // ------------------------------------------------------------------

    private function renderJson(Throwable $e): Response
    {
        if ($e instanceof ValidationException) {
            return $this->json(422, ErrorCode::ValidationFailed, (string) __('errors.VALIDATION_FAILED'), $e->errors());
        }

        if ($e instanceof BusinessRuleException) {
            return $this->json(
                $e->errorCode->status(),
                $e->errorCode,
                $e->getMessage(),
                $e->field !== null ? [$e->field => [$e->getMessage()]] : [],
                $e->meta,
            );
        }

        if ($e instanceof AuthenticationException) {
            return $this->json(401, ErrorCode::Unauthenticated);
        }

        if ($e instanceof AuthorizationException || $e instanceof AccessDeniedHttpException) {
            return $this->json(403, ErrorCode::PermissionDenied);
        }

        if ($e instanceof ModelNotFoundException || $e instanceof NotFoundHttpException) {
            return $this->json(404, ErrorCode::NotFound);
        }

        if ($e instanceof TokenMismatchException) {
            return $this->json(419, ErrorCode::SessionExpired);
        }

        if ($e instanceof ThrottleRequestsException || $e instanceof TooManyRequestsHttpException) {
            $seconds = $this->retryAfter($e);

            return $this->json(
                429,
                ErrorCode::RateLimited,
                (string) __('errors.RATE_LIMITED', ['seconds' => $seconds]),
                headers: ['Retry-After' => (string) $seconds],
            );
        }

        if ($e instanceof ConflictHttpException) {
            return $this->json(409, ErrorCode::Conflict);
        }

        // A plain abort() keeps its HTTP status in JSON too — an
        // unknown code must not become a 500.
        if ($e instanceof HttpException) {
            return $this->json($e->getStatusCode(), ErrorCode::ServerError, $e->getMessage());
        }

        if ($e instanceof HttpException && $e->getStatusCode() === 503) {
            return $this->json(503, ErrorCode::ServiceUnavailable);
        }

        return $this->json(500, ErrorCode::ServerError); // unreachable safety net
    }

    // ------------------------------------------------------------------
    // HTML contract
    // ------------------------------------------------------------------

    private function renderHtml(Throwable $e): ?Response
    {
        if ($e instanceof ValidationException) {
            return null; // Laravel redirects back with $errors + old input
        }

        if ($e instanceof BusinessRuleException) {
            // Field errors map to their input; everything else uses
            // the _form contract shown as the alert above the form.
            return back()
                ->withErrors([$e->field ?? '_form' => $e->getMessage()])
                ->withInput();
        }

        if ($e instanceof AuthenticationException) {
            return redirect('/login'); // route named by S07
        }

        if ($e instanceof AuthorizationException || $e instanceof AccessDeniedHttpException) {
            return response()->view('errors.403', [], 403);
        }

        if ($e instanceof ModelNotFoundException || $e instanceof NotFoundHttpException) {
            return response()->view('errors.404', [], 404);
        }

        if ($e instanceof TokenMismatchException) {
            return response()->view('errors.419', [], 419);
        }

        if ($e instanceof ThrottleRequestsException || $e instanceof TooManyRequestsHttpException) {
            $seconds = $this->retryAfter($e);

            return response()
                ->view('errors.429', ['retryAfter' => $seconds], 429)
                ->header('Retry-After', (string) $seconds);
        }

        if ($e instanceof ConflictHttpException) {
            return back()
                ->withErrors(['_form' => (string) __('errors.CONFLICT')])
                ->withInput();
        }

        if ($e instanceof HttpException && $e->getStatusCode() === 503) {
            return response()->view('errors.503', [], 503);
        }

        return null;
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    /**
     * Only the listed exception families get a shaped response;
     * every other Throwable is a 500 with an error_id.
     */
    private function isServerError(Throwable $e): bool
    {
        return ! ($e instanceof ValidationException
            || $e instanceof BusinessRuleException
            || $e instanceof AuthenticationException
            || $e instanceof AuthorizationException
            || $e instanceof AccessDeniedHttpException
            || $e instanceof ModelNotFoundException
            || $e instanceof NotFoundHttpException
            || $e instanceof TokenMismatchException
            || $e instanceof ThrottleRequestsException
            || $e instanceof TooManyRequestsHttpException
            || $e instanceof ConflictHttpException
            || $e instanceof HttpException);
    }

    private function retryAfter(Throwable $e): int
    {
        $headers = $e instanceof ThrottleRequestsException || $e instanceof TooManyRequestsHttpException
            ? $e->getHeaders()
            : [];

        return (int) ($headers['Retry-After'] ?? 30);
    }

    /**
     * @param  array<string, array<int, string>>  $fields
     * @param  array<string, mixed>  $meta
     * @param  array<string, string>  $headers
     */
    private function json(
        int $status,
        ErrorCode $code,
        ?string $message = null,
        array $fields = [],
        array $meta = [],
        ?string $errorId = null,
        array $headers = [],
    ): Response {
        $body = [
            'error' => [
                'code' => $code->value,
                'message' => $message ?? (string) __('errors.'.$code->value),
                'fields' => $fields,
                'meta' => $meta,
                'error_id' => $errorId,
            ],
        ];

        return response()->json($body, $status, $headers);
    }

    /**
     * The error_id links the user's report to the exception details
     * (class, message, trace) in the logs — only the id leaves the
     * server.
     */
    private function logServerError(Throwable $e, string $errorId): void
    {
        Log::error('http.server_error', [
            'error_id' => $errorId,
            'exception' => $e::class,
            'message' => $e->getMessage(),
            'file' => $e->getFile().':'.$e->getLine(),
            'trace' => $e->getTraceAsString(),
        ]);
    }
}
