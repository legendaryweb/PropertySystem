<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

class InvalidJsonException extends HttpException
{
    public function __construct()
    {
        parent::__construct(400, 'The request body is not valid JSON.');
    }
}
