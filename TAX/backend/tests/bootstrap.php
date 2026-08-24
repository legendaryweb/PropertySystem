<?php

/**
 * PHPUnit bootstrap for TAX.
 *
 * Docker Compose injects DB_* into the real process environment. Laravel's
 * env() helper reads $_SERVER first; PHPUnit `<env force="true">` only updates
 * putenv/$_ENV, so tests would still boot against live `tax` and
 * RefreshDatabase would wipe it. Force the disposable database in all three
 * places before autoload (and therefore before Laravel) runs.
 */
$force = [
    'APP_ENV' => 'testing',
    'DB_CONNECTION' => 'pgsql',
    'DB_HOST' => 'postgres',
    'DB_PORT' => '5432',
    'DB_DATABASE' => 'tax_testing',
    'DB_USERNAME' => 'pip',
    'DB_PASSWORD' => 'pip',
    'DB_URL' => '',
    'OCR_PROVIDER' => 'null',
];

foreach ($force as $name => $value) {
    putenv($name.'='.$value);
    $_ENV[$name] = $value;
    $_SERVER[$name] = $value;
}

require __DIR__.'/../vendor/autoload.php';
