<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Models\PaymentRequest;
use Illuminate\Http\Client\Factory as HttpFactory;

/**
 * Оплата через Telegram Stars (валюта XTR).
 *
 * Флоу:
 *   1. init() → Bot API createInvoiceLink → ссылка на оплату внутри Telegram
 *   2. Пользователь открывает ссылку и платит звёздами
 *   3. Бот получает pre_checkout_query → отвечает ok
 *   4. Бот получает message.successful_payment (invoice_payload = id платежа)
 *      → TelegramBotController вызывает SubscriptionService->confirm()
 *
 * Подтверждение приходит в вебхук БОТА, а не в наш /billing/webhook,
 * поэтому handleWebhook здесь не используется.
 */
final class TelegramStarsGateway implements PaymentGateway
{
    public function __construct(
        private readonly HttpFactory $http,
        private readonly string $botToken,
        private readonly string $apiUrl,
        private readonly int $timeout = 15,
    ) {
        if ($this->botToken === '') {
            throw new PaymentGatewayException(
                'TELEGRAM_BOT_TOKEN не задан — Telegram Stars недоступны. Укажи токен бота в .env.'
            );
        }
    }

    public function name(): string
    {
        return 'stars';
    }

    public function init(PaymentRequest $request): void
    {
        $plan = $request->plan;
        $stars = (int) ($plan?->starsFor($request->period ?? 'monthly') ?? 0);
        if ($stars <= 0) {
            throw new PaymentGatewayException('У тарифа не задана цена в Telegram Stars (stars_price).');
        }

        $url = rtrim($this->apiUrl, '/').'/bot'.$this->botToken.'/createInvoiceLink';

        $response = $this->http->timeout($this->timeout)->asJson()->post($url, [
            'title' => 'Подписка «'.($plan?->name ?? 'Premium').'»',
            'description' => 'Доступ к tg-monitor на '.($plan?->period_days ?? 30).' дней',
            'payload' => (string) $request->id, // по нему бот сопоставит успешную оплату
            'provider_token' => '',             // для Stars — пустая строка
            'currency' => 'XTR',
            'prices' => [['label' => $plan?->name ?? 'Premium', 'amount' => $stars]],
        ]);

        $link = (string) ($response->json('result') ?? '');
        if ($response->failed() || $link === '') {
            throw new PaymentGatewayException('Не удалось создать Stars-инвойс: '.$response->body());
        }

        $request->fill([
            'external_id' => 'STARS-'.$request->id,
            'qr_payload' => $link,
            'qr_url' => $link,
            'gateway_payload' => ['invoice_link' => $link, 'stars' => $stars],
        ])->save();
    }

    public function refreshStatus(PaymentRequest $request): void
    {
        // Статус приходит пушем в вебхук бота. No-op.
    }

    public function handleWebhook(array $payload, ?string $rawBody = null): ?PaymentRequest
    {
        return null;
    }
}
