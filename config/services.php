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

    'telegram' => [
        'default' => env('TELEGRAM_DEFAULT_CHANNEL', 'wom'),
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'chat_id' => env('TELEGRAM_CHAT_ID'),
        'channels' => [
            'wom' => [
                'bot_token' => env('TELEGRAM_WOM_BOT_TOKEN', env('TELEGRAM_BOT_TOKEN')),
                'chat_id' => env('TELEGRAM_WOM_CHAT_ID', env('TELEGRAM_CHAT_ID')),
            ],
            'claro' => [
                'bot_token' => env('TELEGRAM_CLARO_BOT_TOKEN'),
                'chat_id' => env('TELEGRAM_CLARO_CHAT_ID'),
            ],
        ],
    ],

];
