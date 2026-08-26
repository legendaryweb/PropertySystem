<?php

namespace App\Http\Middleware;

use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken as Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * Issues a per-system XSRF cookie instead of Laravel's shared XSRF-TOKEN.
 *
 * PIP and TAX both set SESSION_DOMAIN=localhost so the SPA on :517x can talk to
 * the API on :808x. Browsers do not isolate cookies by port, so two apps that
 * both emit XSRF-TOKEN overwrite each other and logging into one portal 419s
 * the other. Session cookies are already unique via APP_NAME; this cookie
 * must be too.
 */
class VerifyCsrfToken extends Middleware
{
    /**
     * @param  Request  $request
     * @param  array<string, mixed>  $config
     */
    protected function newCookie($request, $config)
    {
        return new Cookie(
            $config['xsrf_cookie'] ?? 'XSRF-TOKEN',
            $request->session()->token(),
            $this->availableAt(60 * $config['lifetime']),
            $config['path'],
            $config['domain'],
            $config['secure'],
            false,
            false,
            $config['same_site'] ?? null,
            $config['partitioned'] ?? false
        );
    }

    public static function serialized()
    {
        return EncryptCookies::serialized((string) config('session.xsrf_cookie', 'XSRF-TOKEN'));
    }
}
