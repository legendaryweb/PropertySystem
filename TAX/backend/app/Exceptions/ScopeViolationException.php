<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Raised when an operation needs access to another party's profile or entity
 * that the caller does not hold a grant on (D §6, K §3.3).
 *
 * This is a fail-closed signal: a cross-profile calculation or relationship
 * that lacks the required grant on the "other side" refuses loudly rather than
 * silently omitting it and producing a plausible-looking wrong number.
 */
class ScopeViolationException extends HttpException
{
    public function __construct(string $message = 'Cross-entity access denied.')
    {
        parent::__construct(403, $message);
    }
}
