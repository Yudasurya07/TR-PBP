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

    'doku' => [
        'enabled' => (bool) env('PAYMENT_DOKU_ENABLED', false)
            && (bool) env('DOKU_CLIENT_ID')
            && (bool) env('DOKU_SECRET_KEY')
            && (bool) env('DOKU_NOTIFICATION_URL'),
        'client_id' => env('DOKU_CLIENT_ID'),
        'secret_key' => env('DOKU_SECRET_KEY'),
        'notification_url' => env('DOKU_NOTIFICATION_URL'),
        'return_url' => env('DOKU_RETURN_URL', rtrim((string) env('APP_URL', 'http://127.0.0.1:5173'), '/').'/pembayaran'),
        'base_url' => env('DOKU_API_BASE_URL', 'https://api-sandbox.doku.com'),
        'checkout_host' => env('DOKU_CHECKOUT_HOST', 'sandbox.doku.com'),
        'checkout_path' => '/checkout/v1/payment',
        'status_path' => '/orders/v1/status',
        'callback_path' => '/api/payments/doku/callback',
        'timeout' => 15,
    ],

];
