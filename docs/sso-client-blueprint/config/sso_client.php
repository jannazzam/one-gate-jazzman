<?php

declare(strict_types=1);

use App\Models\User;

return [

    /*
    |--------------------------------------------------------------------------
    | SSO Portal Endpoints
    |--------------------------------------------------------------------------
    */
    'portal_url' => rtrim((string) env('SSO_PORTAL_URL', 'http://localhost:8000'), '/'),

    // Optional internal URL for server-to-server /api/sso/exchange calls (e.g. inside Docker).
    'portal_internal_url' => env('SSO_PORTAL_INTERNAL_URL')
        ? rtrim((string) env('SSO_PORTAL_INTERNAL_URL'), '/')
        : null,

    /*
    |--------------------------------------------------------------------------
    | Client Application Credentials
    |--------------------------------------------------------------------------
    */
    'project_slug' => (string) env('SSO_PROJECT_SLUG', ''),
    'client_key' => (string) env('SSO_CLIENT_KEY', ''),
    'client_secret' => (string) env('SSO_CLIENT_SECRET', ''),
    'callback_url' => (string) env('SSO_CALLBACK_URL', ''),

    /*
    |--------------------------------------------------------------------------
    | Local User Synchronization (Template-Neutral)
    |--------------------------------------------------------------------------
    |
    | match_by:
    | - 'email'  : Default neutral mode for existing Laravel apps (works with
    |              standard auto-increment ID & email/password user tables).
    | - 'sso_id' : Match by dedicated sso_id UUID column (fallback to email).
    | - 'uuid'   : Match & assign primary key UUID directly (for UUID-PK apps).
    |
    */
    'user_model' => env('SSO_USER_MODEL', User::class),
    'match_by' => env('SSO_MATCH_USER_BY', 'email'),

    // Column names are written only if the column exists on the local users table.
    'columns' => [
        'sso_id' => env('SSO_SSO_ID_COLUMN', 'sso_id'),
        'role' => env('SSO_ROLE_COLUMN', 'role'),
        'username' => env('SSO_USERNAME_COLUMN', null),
    ],

    /*
    |--------------------------------------------------------------------------
    | Handshake & Session Behavior
    |--------------------------------------------------------------------------
    */
    'timeout' => (int) env('SSO_HTTP_TIMEOUT', 10),
    'require_state' => (bool) env('SSO_REQUIRE_STATE', false),
    'single_logout' => (bool) env('SSO_SINGLE_LOGOUT', true),
    'redirect_after_login' => env('SSO_REDIRECT_AFTER_LOGIN', '/'),

];
