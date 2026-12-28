<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Authorization Code Lifetime
    |--------------------------------------------------------------------------
    |
    | Short-lived TTL (in seconds) for one-time authorization codes issued
    | during SSO login before being exchanged server-to-server.
    |
    */
    'code_ttl_seconds' => (int) env('SSO_CODE_TTL', 60),

    /*
    |--------------------------------------------------------------------------
    | Portal Authentication & Registration Policy
    |--------------------------------------------------------------------------
    */
    'allow_public_register' => (bool) env('SSO_ALLOW_PUBLIC_REGISTER', false),
    'allow_portal_login' => (bool) env('SSO_ALLOW_PORTAL_LOGIN', true),

    /*
    |--------------------------------------------------------------------------
    | Callback Security Validation
    |--------------------------------------------------------------------------
    */
    'enforce_callback_host_match' => (bool) env('SSO_ENFORCE_CALLBACK_HOST_MATCH', true),

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting
    |--------------------------------------------------------------------------
    */
    'rate_limits' => [
        'login_per_minute' => (int) env('SSO_LOGIN_RATE_LIMIT', 10),
        'exchange_per_minute' => (int) env('SSO_EXCHANGE_RATE_LIMIT', 60),
    ],

    /*
    |--------------------------------------------------------------------------
    | Project Icon Mode & Role Presets
    |--------------------------------------------------------------------------
    |
    | icon_mode: 'text' (Heroicon class name) or 'image' (uploaded logo file).
    |
    */
    'icon_mode' => env('SSO_PROJECT_ICON_MODE', 'text'),

    'default_roles' => [
        'superadmin' => 'Superadmin',
        'manager' => 'Manager',
        'pm' => 'Project Manager',
        'staff' => 'Staff',
    ],

];
