<?php

/**
 * PHPUnit bootstrap for TAX.
 *
 * Docker Compose injects DB_* into the real process environment, and Laravel's
 * env() helper can read those values before PHPUnit's own settings are visible.
 * phpunit.xml already pins the disposable `tax_testing` database via
 * `<env force="true">` and `<server force="true">` entries; PHPUnit applies
 * those to putenv()/$_ENV/$_SERVER *before* this bootstrap runs, so a value set
 * there (or exported in the real environment) must win.
 *
 * This file therefore only back-fills defaults for keys that are genuinely
 * absent. It never overwrites DB_* that the environment or phpunit.xml already
 * supplied — that keeps Docker CI green (which relies on the `postgres`/`pip`
 * defaults) while allowing bare-metal runs to point DB_HOST/DB_PASSWORD at a
 * local cluster via phpunit.xml or the process environment.
 */
$defaults = [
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

foreach ($defaults as $name => $default) {
    $alreadySet = getenv($name) !== false
        || array_key_exists($name, $_ENV)
        || array_key_exists($name, $_SERVER);

    if ($alreadySet) {
        continue;
    }

    putenv($name.'='.$default);
    $_ENV[$name] = $default;
    $_SERVER[$name] = $default;
}

require __DIR__.'/../vendor/autoload.php';
