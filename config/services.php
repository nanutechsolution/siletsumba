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
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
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

    'recaptcha' => [
        'secret' => env('RECAPTCHA_SECRET_KEY'),
        'sitekey' => env('RECAPTCHA_SITE_KEY'),
    ],

    'fonnte' => [
        'token' => env('FONNTE_TOKEN'),
        'admin_phone' => env('HP_ADMIN'),
        'timeout' => env('FONNTE_TIMEOUT', 10),
    ],

    /*
    |--------------------------------------------------------------------------
    | Layanan AI Newsroom (protokol OpenAI-compatible)
    |--------------------------------------------------------------------------
    | Default memakai NVIDIA NIM (API key gratis dari OpenCode). Gateway gratis
    | OpenCode (https://opencode.ai/inference/openai/v1) juga tersedia sebagai
    | preset di AI Newsroom -> Pengaturan AI.
    */
    'openai' => [
        'key' => env('AI_API_KEY', env('OPENAI_API_KEY')),
        'base_url' => env('AI_BASE_URL', env('OPENAI_BASE_URL', 'https://integrate.api.nvidia.com/v1')),
        'model' => env('AI_MODEL', env('OPENAI_MODEL', 'nvidia/nemotron-3.5-lightning-30b-a3b')),
        'image_model' => env('AI_IMAGE_MODEL', env('OPENAI_IMAGE_MODEL', 'pollinations')),
    ],

];