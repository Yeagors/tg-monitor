<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Models\PaymentRequest;

/**
 * Мост между приложением и провайдером оплаты.
 * Реализации: FakePaymentGateway, TBankPaymentGateway, TelegramStarsGateway.
 */
interface PaymentGateway
{
    /**
     * Регистрирует платёж на стороне провайдера и сохраняет идентификаторы/ссылку в PaymentRequest.
     */
    public function init(PaymentRequest $request): void;

    /**
     * Подтягивает актуальный статус у провайдера; обновляет PaymentRequest при изменении.
     */
    public function refreshStatus(PaymentRequest $request): void;

    /**
     * Обрабатывает вебхук-уведомление от провайдера.
     * Возвращает найденный PaymentRequest или null, если сопоставить не удалось.
     *
     * @param  array<string, mixed>  $payload
     */
    public function handleWebhook(array $payload, ?string $rawBody = null): ?PaymentRequest;

    /**
     * Ключ провайдера для логов/хранения ("fake" / "tbank" / "stars").
     */
    public function name(): string;
}
