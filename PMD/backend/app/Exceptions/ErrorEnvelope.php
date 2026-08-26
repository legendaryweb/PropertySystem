<?php

namespace App\Exceptions;

use App\Domain\Assumptions\MissingAssumptionException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class ErrorEnvelope
{
    public static function status(Throwable $e): int
    {
        if ($e instanceof ValidationException || $e instanceof MissingAssumptionException) {
            return 422;
        }

        if ($e instanceof AuthenticationException) {
            return 401;
        }

        if ($e instanceof HttpExceptionInterface) {
            $status = $e->getStatusCode();

            return $status >= 400 && $status < 600 ? $status : 500;
        }

        return 500;
    }

    public static function code(Throwable $e, int $status): string
    {
        if ($e instanceof ScopeViolationException) {
            return 'entity_scope_violation';
        }

        if ($e instanceof InvalidJsonException) {
            return 'invalid_json';
        }

        if ($e instanceof MissingAssumptionException) {
            return 'missing_assumption';
        }

        return match ($status) {
            400 => 'bad_request',
            401 => 'unauthenticated',
            403 => 'forbidden',
            404 => 'not_found',
            405 => 'method_not_allowed',
            409 => 'conflict',
            419 => 'csrf_token_mismatch',
            422 => 'validation_failed',
            429 => 'too_many_requests',
            503 => 'service_unavailable',
            default => $status >= 500 ? 'server_error' : 'error',
        };
    }

    public static function message(Throwable $e, int $status): string
    {
        if ($e instanceof ValidationException) {
            return $e->getMessage() ?: 'The given data was invalid.';
        }

        if ($status === 404) {
            return 'Not found.';
        }

        if ($status >= 500) {
            return 'Server error.';
        }

        return $e->getMessage() ?: self::fallbackMessage($status);
    }

    private static function fallbackMessage(int $status): string
    {
        return match ($status) {
            400 => 'Bad request.',
            401 => 'Unauthenticated.',
            403 => 'Forbidden.',
            405 => 'Method not allowed.',
            409 => 'Conflict.',
            419 => 'CSRF token mismatch.',
            429 => 'Too many requests.',
            503 => 'Service unavailable.',
            default => 'Error.',
        };
    }

    /**
     * @return array<string, mixed>
     */
    public static function toArray(Throwable $e): array
    {
        $status = self::status($e);

        $payload = [
            'message' => self::message($e, $status),
            'code' => self::code($e, $status),
        ];

        if ($e instanceof ValidationException) {
            $payload['errors'] = $e->errors();
        }

        return $payload;
    }
}
