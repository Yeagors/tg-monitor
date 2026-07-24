<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Models\PaymentRequest;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Log;

/**
 * Боевой эквайринг T-Bank (СБП QR).
 *
 * Docs: https://developer.tbank.ru/eacq/scenarios/payments/nonPCI
 *
 * Флоу:
 *   1. POST {api_url}/Init     → PaymentId
 *   2. POST {api_url}/GetQr    → Data (СБП-строка)
 *   3. Показываем QR/ссылку пользователю
 *   4. POST {api_url}/GetState → опрос (fallback)
 *   5. T-Bank → POST наш /billing/webhook/tbank с финальным статусом
 *
 * Пока креды не заданы — класс кидает исключение (держим PAYMENTS_GATEWAY=fake).
 */
final class TBankPaymentGateway implements PaymentGateway
{
    public function __construct(
        private readonly HttpFactory $http,
        private readonly string $terminalKey,
        private readonly string $password,
        private readonly string $apiUrl,
        private readonly int $timeout = 15,
        private readonly ?string $successUrl = null,
        private readonly ?string $failUrl = null,
    ) {
        if ($this->terminalKey === '' || $this->password === '') {
            throw new PaymentGatewayException(
                'T-Bank креды не настроены. Заполни TBANK_TERMINAL_KEY и TBANK_PASSWORD в .env '
                .'или оставь PAYMENTS_GATEWAY=fake для симулятора.'
            );
        }
    }

    public function name(): string
    {
        return 'tbank';
    }

    public function init(PaymentRequest $request): void
    {
        $planName = $request->plan?->name ?? 'подписка';

        $initBody = [
            'TerminalKey' => $this->terminalKey,
            // T-Bank принимает копейки (сумма × 100).
            'Amount' => (int) round($request->payable_amount * 100),
            'OrderId' => (string) $request->id,
            'Description' => "Подписка «{$planName}» tg-monitor #{$request->id}",
            'NotificationURL' => route('billing.webhook.tbank'),
        ];
        if ($this->successUrl) {
            $initBody['SuccessURL'] = $this->successUrl;
        }
        if ($this->failUrl) {
            $initBody['FailURL'] = $this->failUrl;
        }
        $initBody['Token'] = $this->signToken($initBody);

        $initResp = $this->post('Init', $initBody);
        if (! ($initResp['Success'] ?? false)) {
            throw new PaymentGatewayException('T-Bank Init failed: '.($initResp['Message'] ?? json_encode($initResp)));
        }
        $paymentId = (string) ($initResp['PaymentId'] ?? '');

        $qrBody = ['TerminalKey' => $this->terminalKey, 'PaymentId' => $paymentId];
        $qrBody['Token'] = $this->signToken($qrBody);
        $qrResp = $this->post('GetQr', $qrBody);
        if (! ($qrResp['Success'] ?? false)) {
            throw new PaymentGatewayException('T-Bank GetQr failed: '.($qrResp['Message'] ?? json_encode($qrResp)));
        }

        $request->fill([
            'external_id' => $paymentId,
            'qr_payload' => (string) ($qrResp['Data'] ?? ''),
            'qr_url' => (string) ($qrResp['Data'] ?? ''),
            'gateway_payload' => ['init' => $initResp, 'qr' => $qrResp],
        ])->save();
    }

    public function refreshStatus(PaymentRequest $request): void
    {
        if (! $request->external_id) {
            return;
        }
        $body = ['TerminalKey' => $this->terminalKey, 'PaymentId' => $request->external_id];
        $body['Token'] = $this->signToken($body);
        $resp = $this->post('GetState', $body);
        if (! ($resp['Success'] ?? false)) {
            return;
        }
        $this->applyExternalStatus($request, (string) ($resp['Status'] ?? ''), $resp);
    }

    public function handleWebhook(array $payload, ?string $rawBody = null): ?PaymentRequest
    {
        $incomingToken = (string) ($payload['Token'] ?? '');
        $check = $payload;
        unset($check['Token']);
        if ($this->signToken($check) !== $incomingToken) {
            Log::warning('TBank webhook с неверным Token', ['payload' => $payload]);

            return null;
        }

        $orderId = (int) ($payload['OrderId'] ?? 0);
        $request = $orderId ? PaymentRequest::find($orderId) : null;
        if (! $request) {
            return null;
        }

        $this->applyExternalStatus($request, (string) ($payload['Status'] ?? ''), $payload);

        return $request;
    }

    /**
     * Отражает статус провайдера в подписке через SubscriptionService (идемпотентно)
     *
     * @param  array<string, mixed>  $raw
     */
    private function applyExternalStatus(PaymentRequest $request, string $externalStatus, array $raw): void
    {
        $status = strtoupper($externalStatus);

        $request->gateway_payload = array_merge((array) $request->gateway_payload, [
            'last_remote_status' => $externalStatus,
        ]);
        $request->save();

        $service = app(SubscriptionService::class);

        if (in_array($status, ['CONFIRMED', 'AUTHORIZED'], true)) {
            $service->confirm($request);
        } elseif (in_array($status, ['REJECTED', 'DEADLINE_EXPIRED', 'CANCELED', 'CANCELLED', 'REVERSED', 'REFUNDED'], true)) {
            $service->fail($request, $status);
        }
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    private function post(string $method, array $body): array
    {
        $url = rtrim($this->apiUrl, '/').'/'.ltrim($method, '/');

        return $this->http->timeout($this->timeout)
            ->asJson()
            ->acceptJson()
            ->post($url, $body)
            ->throw()
            ->json() ?? [];
    }

    /**
     * Токен T-Bank: берём скалярные поля, добавляем Password, сортируем по ключу,
     * конкатенируем значения, SHA256 hex.
     * https://developer.tbank.ru/eacq/api-reference/sign-request
     *
     * @param  array<string, mixed>  $body
     */
    private function signToken(array $body): string
    {
        $flat = [];
        foreach ($body as $k => $v) {
            if (is_scalar($v) || $v === null) {
                $flat[$k] = $v === false ? 'false' : ($v === true ? 'true' : (string) $v);
            }
        }
        $flat['Password'] = $this->password;
        ksort($flat);

        return hash('sha256', implode('', $flat));
    }
}
