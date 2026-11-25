<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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
    'two_c2p' => [
    'base_url' => env('TWO_C2P_BASE_URL'),
    'merchant_id' => env('TWO_C2P_MERCHANT_ID'),
    'secret_key' => env('TWO_C2P_SECRET_KEY'),
    'currency' => env('TWO_C2P_CURRENCY'),
    'environment' => env('PAYMENT_ENV', 'sandbox'),
    'frontend_url' => env('FRONTEND_URL'),
    'backend_public_url' => env('BACKEND_PUBLIC_URL'),
]

];
