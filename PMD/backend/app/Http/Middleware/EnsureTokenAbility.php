<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Laravel\Sanctum\Exceptions\MissingAbilityException;
use Laravel\Sanctum\TransientToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforce token abilities for machine clients while leaving human sessions
 * unrestricted (deliverable D §4.2).
 *
 * Cookie Sanctum login returns the user and no PAT. Humans must not need
 * `pmd:read` / `pmd:write` on the session. Service tokens are scoped to the
 * abilities they were issued with.
 */
class EnsureTokenAbility
{
    public function handle(Request $request, Closure $next, string ...$abilities): Response
    {
        $bearer = $request->bearerToken();
        if ($bearer === null || $bearer === '') {
            return $next($request);
        }

        $user = $request->user();

        if ($user === null) {
            throw new AuthenticationException;
        }

        $token = $user->currentAccessToken();
        if ($token === null || $token instanceof TransientToken) {
            return $next($request);
        }

        foreach ($abilities as $ability) {
            if (! $user->tokenCan($ability)) {
                throw new MissingAbilityException($ability, 'Missing required ability.');
            }
        }

        return $next($request);
    }
}
