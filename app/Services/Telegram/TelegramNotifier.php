<?php

declare(strict_types=1);

namespace App\Services\Telegram;

use Illuminate\Http\Client\Factory as HttpFactory;

/**
 * Отправка уведомлений пользователям через бота (Telegram Bot API).
 * Отдельный от userbot-слушателя: это обычный бот от @BotFather.
 */
final class TelegramNotifier
{
    public function __construct(
        private readonly HttpFactory $http,
        private readonly string $botToken,
        private readonly string $apiUrl,
        private readonly int $timeout = 15,
    ) {}

    /**
     * Отправляет текстовое сообщение в чат
     *
     * @return bool успешно ли доставлено
     *
     * @throws TelegramNotifierException
     */
    public function send(string $chatId, string $text): bool
    {
        if ($this->botToken === '') {
            throw new TelegramNotifierException(
                'TELEGRAM_BOT_TOKEN не задан. Получи токен у @BotFather и пропиши в .env.'
            );
        }

        $url = rtrim($this->apiUrl, '/').'/bot'.$this->botToken.'/sendMessage';

        $response = $this->http
            ->timeout($this->timeout)
            ->asJson()
            ->post($url, [
                'chat_id' => $chatId,
                'text' => $text,
                'parse_mode' => 'HTML',
                'disable_web_page_preview' => false,
            ]);

        if ($response->failed()) {
            throw new TelegramNotifierException(
                'Telegram sendMessage вернул '.$response->status().': '.$response->body()
            );
        }

        return (bool) ($response->json('ok') ?? false);
    }
}
