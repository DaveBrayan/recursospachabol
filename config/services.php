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

    'libelula' => [
        'appkey' => env('LIBELULA_APPKEY', ''),
        'api_url' => env('LIBELULA_API_URL', 'https://api.libelula.bo'),
        'moneda' => env('LIBELULA_MONEDA', 'BOB'),
    ],

    'paypal' => [
        'enabled' => (bool) env('PAYPAL_ENABLED', false),
        'environment' => env('PAYPAL_ENVIRONMENT', 'sandbox'),
        'client_id' => env('PAYPAL_CLIENT_ID', ''),
        'client_secret' => env('PAYPAL_CLIENT_SECRET', ''),
        'webhook_id' => env('PAYPAL_WEBHOOK_ID', ''),
        'brand_name' => env('PAYPAL_BRAND_NAME', 'Recursos Pachabol'),
    ],

    'bunny' => [
        'enabled' => (bool) env('BUNNY_ENABLED', false),
        'storage_zone' => env('BUNNY_STORAGE_ZONE', 'pachabol-drive'),
        'api_key' => env('BUNNY_API_KEY', ''),
        'storage_host' => env('BUNNY_STORAGE_HOST', 'https://storage.bunnycdn.com'),
        'base_path' => env('BUNNY_BASE_PATH', 'PachaDash'),
        'cdn_url' => env('BUNNY_CDN_URL', ''),
        'cdn_token_key' => env('BUNNY_CDN_TOKEN_KEY', ''),
        'cdn_token_ttl' => (int) env('BUNNY_CDN_TOKEN_TTL', 3600),
    ],

];
