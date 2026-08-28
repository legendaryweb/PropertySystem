<?php

use App\Exceptions\ErrorEnvelope;
use App\Http\Middleware\EnsureTokenAbility;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\RejectMalformedJson;
use App\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api/v1',
        then: function () {
            Route::middleware('api')
                ->prefix('registry')
                ->group(base_path('routes/registry.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->web(replace: [
            ValidateCsrfToken::class => VerifyCsrfToken::class,
        ]);
        $middleware->api(prepend: [
            RejectMalformedJson::class,
        ]);
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'abilities' => EnsureTokenAbility::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $e, $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return response()->json(
                ErrorEnvelope::toArray($e),
                ErrorEnvelope::status($e),
            );
        });
    })->create();
