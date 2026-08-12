<?php

return [
    'default' => env('AI_PROVIDER', 'ollama'),
    'fallback' => env('AI_FALLBACK_PROVIDER', 'openai'),
    'confidence_threshold' => (float) env('AI_CONFIDENCE_THRESHOLD', 0.75),

    'ollama' => [
        'model' => env('OLLAMA_MODEL', 'llama3.2'),
        'timeout' => (int) env('OLLAMA_TIMEOUT', 120),
    ],

    'openai' => [
        'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
        'timeout' => (int) env('OPENAI_TIMEOUT', 60),
    ],
];
