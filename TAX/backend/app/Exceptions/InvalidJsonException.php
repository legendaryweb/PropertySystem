<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Raised when the request declares JSON but the body cannot be parsed.
 *
 * Laravel otherwise json_decodes the body to null and treats the input as
 * empty, so FormRequest then reports unrelated required fields (e.g. "The
 * name field is required") instead of the actual client error.
 */
class InvalidJsonException extends HttpException
{
    public function __construct()
    {
        parent::__construct(400, 'The request body is not valid JSON.');
    }
}
