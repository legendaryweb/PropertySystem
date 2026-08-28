<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

class ScopeViolationException extends HttpException
{
    public function __construct(string $message = 'Cross-entity access denied.')
    {
        parent::__construct(403, $message);
    }
}
