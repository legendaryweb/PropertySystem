<?php

$force = [
    'APP_ENV' => 'testing',
    'APP_KEY' => 'base64:2fl+Ktvkfl+Fuz4Qp/Ej30NCIRbcX6lOAiNTzXbz8jQ=',
    'DB_CONNECTION' => 'pgsql',
    'DB_HOST' => 'postgres',
    'DB_PORT' => '5432',
    'DB_DATABASE' => 'pmd_testing',
    'DB_USERNAME' => 'pip',
    'DB_PASSWORD' => 'pip',
    'DB_URL' => '',
];

foreach ($force as $name => $value) {
    putenv($name.'='.$value);
    $_ENV[$name] = $value;
    $_SERVER[$name] = $value;
}

require __DIR__.'/../vendor/autoload.php';
