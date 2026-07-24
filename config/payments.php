<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Шлюз по умолчанию
    |--------------------------------------------------------------------------
    | "fake" — симулятор (QR/кнопка подтверждения без реальных денег).
    | Переключить на "tbank", когда заполнены эквайринговые креды.
    | Telegram Stars выбирается пользователем явно на странице тарифа.
    */
    'default' => env('PAYMENTS_GATEWAY', 'fake'),

    'gateways' => [

        'fake' => [
            'driver' => 'fake',
        ],

        'tbank' => [
            'driver' => 'tbank',
            'terminal_key' => env('TBANK_TERMINAL_KEY', ''),
            'password' => env('TBANK_PASSWORD', ''),
            // Test: https://rest-api-test.tinkoff.ru/v2/ | Prod: https://securepay.tinkoff.ru/v2/
            'api_url' => env('TBANK_API_URL', 'https://securepay.tinkoff.ru/v2/'),
            'success_url' => env('TBANK_SUCCESS_URL', ''),
            'fail_url' => env('TBANK_FAIL_URL', ''),
            'http_timeout' => 15,
        ],

        'stars' => [
            'driver' => 'stars',
            'bot_token' => env('TELEGRAM_BOT_TOKEN', ''),
            'api_url' => env('TELEGRAM_BOT_API_URL', 'https://api.telegram.org'),
        ],

    ],
];
