<?php

return [
    /*
    |--------------------------------------------------------------------------
    | AI Driver
    |--------------------------------------------------------------------------
    |
    | Supported values: "gemini" or "openapi". This driver controls which
    | implementation is bound in the container and used by the business logic.
    |
    */
    'driver' => env('AI_DRIVER', 'gemini'),

    'gemini_model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),

    'openapi_base_url' => env('OPENAPI_BASE_URL', 'https://api.openai.com/v1'),
    'openapi_api_key' => env('OPENAPI_API_KEY'),
    'openapi_model' => env('OPENAPI_MODEL', 'gpt-4o-mini'),
    'openapi_temperature' => env('OPENAPI_TEMPERATURE', 0.2),
];
