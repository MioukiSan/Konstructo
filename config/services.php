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

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'refresh_token' => env('GOOGLE_REFRESH_TOKEN'),
        'redirect_uri' => env('GOOGLE_REDIRECT_URI', 'http://localhost'),
    ],

    'groq' => [
        'api_key' => env('GROQ_API_KEY'),
    ],

    'hub' => [
        'url' => env('HUB_PORTAL_URL', 'http://localhost:8001'),
        'internal_url' => env('HUB_INTERNAL_URL', env('HUB_PORTAL_URL', 'http://localhost:8001')),
        'client_id' => env('HUB_CLIENT_ID', 'konstrukto'),
        'client_secret' => env('HUB_CLIENT_SECRET'),
        'session_lifetime_seconds' => (int) env('HUB_SESSION_LIFETIME_SECONDS', 300),
        'admin_roles' => array_values(array_filter(array_map('trim', explode(',', (string) env('HUB_ADMIN_ROLES', 'hub_superadmin'))))),
        'staff_roles' => array_values(array_filter(array_map('trim', explode(',', (string) env('HUB_STAFF_ROLES', 'staff,department_admin'))))),
        'centralized_notifications' => (bool) env('HUB_CENTRALIZED_NOTIFICATIONS', true),
    ],

];
