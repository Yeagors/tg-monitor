<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Models\PaymentRequest;
use Illuminate\Support\Str;

/**
 * Симулятор оплаты: имитирует СБП-флоу без обращения к провайдеру.
 * QR-строка — это наш же URL подтверждения; переход по нему (или кнопка
 * «Имитировать оплату») подтверждает платёж и активирует подписку.
 *
 * Переключается на боевой шлюз через config/payments.php.
 */
final class FakePaymentGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'fake';
    }

    public function init(PaymentRequest $request): void
    {
        $confirmUrl = route('billing.fake.confirm', ['payment' => $request->id]);

        $request->fill([
            'external_id' => 'FAKE-'.strtoupper(Str::random(10)),
            'qr_payload' => $confirmUrl,
            'qr_url' => $confirmUrl,
            'gateway_payload' => ['note' => 'Демо-шлюз. Реальные деньги не списываются.'],
        ])->save();
    }

    public function refreshStatus(PaymentRequest $request): void
    {
        // Локальный статус — источник истины. No-op.
    }

    public function handleWebhook(array $payload, ?string $rawBody = null): ?PaymentRequest
    {
        return null;
    }
}
