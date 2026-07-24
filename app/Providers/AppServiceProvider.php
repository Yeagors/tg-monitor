<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\Matching\ClaudeMatcher;
use App\Services\Matching\MatchBatchClient;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\Telegram\TelegramNotifier;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Регистрирует сервисы приложения
     */
    public function register(): void
    {
        $this->app->singleton(PaymentGatewayManager::class, function ($app): PaymentGatewayManager {
            return new PaymentGatewayManager($app, config('payments', []));
        });

        $this->app->singleton(ClaudeMatcher::class, function ($app): ClaudeMatcher {
            return new ClaudeMatcher(
                http: $app->make(HttpFactory::class),
                apiKey: (string) config('services.anthropic.key', ''),
                baseUrl: (string) config('services.anthropic.base_url', 'https://api.anthropic.com'),
                model: (string) config('services.anthropic.model', 'claude-haiku-4-5-20251001'),
                version: (string) config('services.anthropic.version', '2023-06-01'),
                maxTokens: (int) config('services.anthropic.max_tokens', 512),
                timeout: (int) config('services.anthropic.timeout', 30),
            );
        });

        $this->app->singleton(MatchBatchClient::class, function ($app): MatchBatchClient {
            return new MatchBatchClient(
                http: $app->make(HttpFactory::class),
                apiKey: (string) config('services.anthropic.key', ''),
                baseUrl: (string) config('services.anthropic.base_url', 'https://api.anthropic.com'),
                version: (string) config('services.anthropic.version', '2023-06-01'),
                timeout: (int) config('services.anthropic.timeout', 30),
            );
        });

        $this->app->singleton(TelegramNotifier::class, function ($app): TelegramNotifier {
            return new TelegramNotifier(
                http: $app->make(HttpFactory::class),
                botToken: (string) config('services.telegram.bot_token', ''),
                apiUrl: (string) config('services.telegram.api_url', 'https://api.telegram.org'),
            );
        });
    }

    /**
     * Инициализирует сервисы приложения
     */
    public function boot(): void
    {
        //
    }
}
