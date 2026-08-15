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
 * humans authenticate through the session cookie and are given full PIP access
 * (C §7a — shared intelligence), while every service token is scoped to the
 * abilities it was issued with. This is the "service tokens are rejected on
 * browser-session routes and vice versa" rule, implemented by checking the
 * transport rather than a token type that tests cannot reproduce.
 */
class EnsureTokenAbility
{
    /**
     * @param  list<string>  $abilities
     */
    public function handle(Request $request, Closure $next, string ...$abilities): Response
    {
        // No bearer token → a session-authenticated human. Not ability-scoped.
        if ($request->bearerToken() === null) {
            return $next($request);
        }

        $user = $request->user();

        if ($user === null || $user->currentAccessToken() === null) {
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
