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

    /*
    |--------------------------------------------------------------------------
    | Anthropic (Claude) — мозг матчинга объявлений под фильтры
    |--------------------------------------------------------------------------
    | По умолчанию Haiku: дёшево и быстро для рутинного «подходит/нет».
    | Opus держим на сложные случаи (переключается через ANTHROPIC_MODEL).
    */
    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
        'base_url' => env('ANTHROPIC_BASE_URL', 'https://api.anthropic.com'),
        'model' => env('ANTHROPIC_MODEL', 'claude-haiku-4-5-20251001'),
        'version' => env('ANTHROPIC_VERSION', '2023-06-01'),
        'max_tokens' => (int) env('ANTHROPIC_MAX_TOKENS', 512),
        'timeout' => (int) env('ANTHROPIC_TIMEOUT', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Telegram — слушатель (MadelineProto, userbot) + бот рассылки (Bot API)
    |--------------------------------------------------------------------------
    | api_id/api_hash — с my.telegram.org, для userbot-слушателя.
    | bot_token — от @BotFather, для рассылки уведомлений и Telegram Stars.
    */
    'telegram' => [
        // Userbot-слушатель (MTProto)
        'api_id' => env('TELEGRAM_API_ID'),
        'api_hash' => env('TELEGRAM_API_HASH'),
        'listener_phone' => env('TELEGRAM_LISTENER_PHONE'),
        'session_path' => env('TELEGRAM_SESSION_PATH', storage_path('app/telegram/listener.madeline')),

        // Бот рассылки (Bot API)
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'bot_username' => env('TELEGRAM_BOT_USERNAME'),
        'api_url' => env('TELEGRAM_BOT_API_URL', 'https://api.telegram.org'),
    ],

];
