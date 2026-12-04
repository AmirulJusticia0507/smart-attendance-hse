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

    'vision' => [
        'url' => env('VISION_API_URL', 'http://vision:8000'),
        'key' => env('VISION_API_KEY'),
        'timeout' => (int) env('VISION_API_TIMEOUT', 15),
    ],

    'hse_telegram' => [
        'bot_token' => env('HSE_TELEGRAM_BOT_TOKEN'),
        'chat_id' => env('HSE_TELEGRAM_CHAT_ID'),
    ],

    'griphub' => [
        'base_url' => rtrim((string) env('GRIPHUB_BASE_URL', 'https://griphubrouter.web.id/v1'), '/'),
        'api_key' => env('GRIPHUB_API_KEY'),
        'model' => env('GRIPHUB_MODEL'),
        'image_model' => env('GRIPHUB_IMAGE_MODEL', 'gpt-image'),
        'timeout' => (int) env('GRIPHUB_TIMEOUT', 60),
    ],

];
