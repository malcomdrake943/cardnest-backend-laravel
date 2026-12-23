<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Control Panel Enable Flag
    |--------------------------------------------------------------------------
    |
    | Set to false to completely disable the hidden control panel (returns 404).
    | Feature switches stored in JSON will still be enforced by the gateway.
    |
    */

    'enabled' => (bool) env('CONTROL_PANEL_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Hidden Control Panel URL Path
    |--------------------------------------------------------------------------
    |
    | A non-obvious path segment under the API Gateway domain.
    | Example: https://gateway.example.com/_cn-ops-7f9a3c
    |
    */

    'path' => trim((string) env('CONTROL_PANEL_PATH', '_cn-ops-7f9a3c'), '/'),

    /*
    |--------------------------------------------------------------------------
    | Control Panel Password
    |--------------------------------------------------------------------------
    |
    | Supports either a plain text value or a bcrypt/argon2 hash.
    | Fails closed if left empty (nobody can log in).
    |
    */

    'password' => (string) env('CONTROL_PANEL_PASSWORD', ''),

    /*
    |--------------------------------------------------------------------------
    | Session TTL (Minutes)
    |--------------------------------------------------------------------------
    */

    'session_ttl_minutes' => (int) env('CONTROL_PANEL_SESSION_TTL', 120),

    /*
    |--------------------------------------------------------------------------
    | JSON Persistence Paths (Zero DB Dependency)
    |--------------------------------------------------------------------------
    */

    'storage_path' => env('CONTROL_PANEL_STORAGE_PATH', storage_path('app/feature_switches.json')),

    'rate_limit_path' => env('CONTROL_PANEL_RATE_LIMIT_PATH', storage_path('app/control_panel_rate_limit.json')),

    /*
    |--------------------------------------------------------------------------
    | Login Rate Limiting
    |--------------------------------------------------------------------------
    */

    'max_login_attempts' => (int) env('CONTROL_PANEL_MAX_ATTEMPTS', 5),

    'lockout_minutes' => (int) env('CONTROL_PANEL_LOCKOUT_MINUTES', 15),

    /*
    |--------------------------------------------------------------------------
    | Default HTTP Status Code for Disabled Endpoints
    |--------------------------------------------------------------------------
    |
    | Allowed values: 503, 404, 204, 410.
    | Response body is always empty ("").
    |
    */

    'default_disabled_status' => (int) env('CONTROL_PANEL_DISABLED_STATUS', 503),

];
