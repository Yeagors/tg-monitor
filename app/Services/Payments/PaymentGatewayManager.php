<?php

declare(strict_types=1);

namespace App\Services\Payments;

use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Client\Factory as HttpFactory;

/**
 * Строит нужный PaymentGateway по конфигу. Singleton (см. AppServiceProvider).
 */
final class PaymentGatewayManager
{
    private ?PaymentGateway $cached = null;

    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        private readonly Container $app,
        private readonly array $config,
    ) {}

    public function default(): PaymentGateway
    {
        return $this->cached ??= $this->make((string) ($this->config['default'] ?? 'fake'));
    }

    public function make(string $name): PaymentGateway
    {
        $cfg = $this->config['gateways'][$name] ?? null;
        if (! $cfg) {
            throw new PaymentGatewayException("Неизвестный платёжный шлюз: {$name}");
        }

        $http = $this->app->make(HttpFactory::class);

        return match ($cfg['driver']) {
            'fake' => new FakePaymentGateway,
            'tbank' => new TBankPaymentGateway(
                http: $http,
                terminalKey: (string) ($cfg['terminal_key'] ?? ''),
                password: (string) ($cfg['password'] ?? ''),
                apiUrl: (string) ($cfg['api_url'] ?? ''),
                timeout: (int) ($cfg['http_timeout'] ?? 15),
                successUrl: $cfg['success_url'] ?? null,
                failUrl: $cfg['fail_url'] ?? null,
            ),
            'stars' => new TelegramStarsGateway(
                http: $http,
                botToken: (string) ($cfg['bot_token'] ?? ''),
                apiUrl: (string) ($cfg['api_url'] ?? 'https://api.telegram.org'),
            ),
            default => throw new PaymentGatewayException("Неподдерживаемый драйвер: {$cfg['driver']}"),
        };
    }
}
