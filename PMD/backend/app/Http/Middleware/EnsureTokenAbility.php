<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Laravel\Sanctum\Exceptions\MissingAbilityException;
use Symfony\Component\HttpFoundation\Response;

class EnsureTokenAbility
{
    public function handle(Request $request, Closure $next, string ...$abilities): Response
    {
        if ($request->bearerToken() === null) {
            return $next($request);
        }

        $user = $request->user();

        if ($user === null) {
            throw new AuthenticationException;
        }

        foreach ($abilities as $ability) {
            if (! $user->tokenCan($ability)) {
                throw new MissingAbilityException($ability, 'Missing required ability.');
            }
        }

        return $next($request);
    }
}
