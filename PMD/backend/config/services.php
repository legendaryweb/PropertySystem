<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
    ],

    'opensearch' => [
        'host' => env('OPENSEARCH_HOST', 'localhost'),
        'port' => env('OPENSEARCH_PORT', 9200),
        'scheme' => env('OPENSEARCH_SCHEME', 'http'),
        'index' => env('OPENSEARCH_INDEX', 'pip_entities'),
    ],

    'ollama' => [
        'url' => env('OLLAMA_URL', sprintf(
            'http://%s:%s',
            env('OLLAMA_HOST', 'localhost'),
            env('OLLAMA_PORT', 11434),
        )),
    ],

    'tesseract' => [
        'binary' => env('TESSERACT_BINARY', 'tesseract'),
        'language' => env('TESSERACT_LANGUAGE', 'eng'),
    ],

    'ocr' => [
        'default' => env('OCR_PROVIDER', 'tesseract'),
    ],

    'registry' => [
        'base_url' => env('REGISTRY_BASE_URL'),
    ],

    'pip' => [
        'base_url' => env('PIP_BASE_URL'),
        'token' => env('PIP_SERVICE_TOKEN'),
    ],

    'tax' => [
        'base_url' => env('TAX_BASE_URL'),
        'ingest_token' => env('TAX_INGEST_TOKEN'),
    ],

    'hermes' => [
        'enabled' => env('HERMES_ENABLED', false),
        'base_url' => env('HERMES_BASE_URL'),
        'token' => env('HERMES_TOKEN'),
    ],

];
