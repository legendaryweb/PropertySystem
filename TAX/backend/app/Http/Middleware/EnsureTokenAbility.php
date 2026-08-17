<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Laravel\Sanctum\Exceptions\MissingAbilityException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforce token abilities for machine clients while leaving human sessions
 * unrestricted (deliverable D §4.2).
 *
 * The presence of a bearer token is the signal that a request is machine-made:
 * humans authenticate through the session cookie, while every service token is
 * scoped to the abilities it was issued with. `auth:sanctum` has already
 * resolved the token user before this middleware runs, so `tokenCan()` is the
 * only gate needed once a bearer token is present.
 */
class EnsureTokenAbility
{
    public function handle(Request $request, Closure $next, string ...$abilities): Response
    {
        // No bearer token → a session-authenticated human. Not ability-scoped.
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
