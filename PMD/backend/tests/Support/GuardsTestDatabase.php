<?php

namespace Tests\Support;

/**
 * Abort any Laravel-booted test that is not pointed at a disposable `*_testing`
 * database in APP_ENV=testing.
 */
trait GuardsTestDatabase
{
    protected function guardTestDatabase(): void
    {
        $connection = config('database.default');
        $database = (string) config("database.connections.{$connection}.database");

        if (! str_ends_with($database, '_testing')) {
            throw new \RuntimeException(
                "Refusing to run database tests against '{$database}' "
                ."(connection '{$connection}'). Integration and Functional "
                .'suites may only use a \'*_testing\' database (never live pip/pmd/tax). '
                .'On Contabo run the smoke script instead of phpunit.'
            );
        }

        if (config('app.env') !== 'testing') {
            throw new \RuntimeException(
                'Refusing to run database tests outside APP_ENV=testing '
                .'(APP_ENV='.config('app.env').').'
            );
        }
    }
}
