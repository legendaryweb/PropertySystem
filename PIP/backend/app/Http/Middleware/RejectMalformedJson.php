<?php

namespace App\Http\Middleware;

use App\Exceptions\InvalidJsonException;
use Closure;
use Illuminate\Http\Request;
use JsonException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fail closed on a JSON Content-Type whose body is not JSON.
 *
 * Without this, json_decode() yields null, the request looks empty, and
 * validation reports the first required field as missing (D §6: 400 for a
 * malformed request, not 422).
 */
class RejectMalformedJson
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->shouldInspect($request)) {
            return $next($request);
        }

        try {
            json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new InvalidJsonException;
        }

        return $next($request);
    }

    private function shouldInspect(Request $request): bool
    {
        if (! $request->isJson()) {
            return false;
        }

        $content = $request->getContent();

        return is_string($content) && $content !== '';
    }
}
