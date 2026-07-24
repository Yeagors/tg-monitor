<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\PaymentRequest;
use App\Models\User;
use App\Services\Payments\SubscriptionService;
use App\Services\Telegram\TelegramNotifier;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Вебхук Telegram-бота: привязка аккаунта (/start токен) и подтверждение
 * оплаты через Telegram Stars (pre_checkout_query + successful_payment).
 */
final class TelegramBotController extends Controller
{
    public function __construct(
        private readonly SubscriptionService $subscriptions,
        private readonly TelegramNotifier $notifier,
        private readonly HttpFactory $http,
    ) {}

    public function webhook(Request $request): Response
    {
        try {
            $update = $request->all();

            if (isset($update['pre_checkout_query'])) {
                $this->answerPreCheckout((string) $update['pre_checkout_query']['id']);
            } elseif (isset($update['message']['successful_payment'])) {
                $this->handleSuccessfulPayment($update['message']);
            } elseif (isset($update['message']['text'])) {
                $this->handleText($update['message']);
            }
        } catch (Throwable $e) {
            report($e);
        }

        return response('OK');
    }

    /**
     * Обрабатывает текстовые команды бота (пока только /start <token>)
     *
     * @param  array<string, mixed>  $message
     */
    private function handleText(array $message): void
    {
        $text = trim((string) ($message['text'] ?? ''));
        $chatId = (string) ($message['chat']['id'] ?? '');
        if ($chatId === '') {
            return;
        }

        if (str_starts_with($text, '/start')) {
            $token = trim(substr($text, strlen('/start')));

            if ($token !== '' && ($userId = Cache::pull('tg_link:'.$token)) !== null) {
                User::whereKey($userId)->update([
                    'telegram_chat_id' => $chatId,
                    'telegram_username' => $message['chat']['username'] ?? null,
                ]);
                $this->notifier->send($chatId, '✅ Аккаунт привязан! Теперь я буду присылать сюда совпадения по вашим фильтрам.');

                return;
            }

            $this->notifier->send($chatId, 'Привет! Чтобы привязать аккаунт, откройте ссылку «Подключить Telegram» в личном кабинете.');
        }
    }

    /**
     * Отвечает на pre_checkout_query — обязательно ok в течение 10 секунд
     */
    private function answerPreCheckout(string $queryId): void
    {
        $this->botApi('answerPreCheckoutQuery', [
            'pre_checkout_query_id' => $queryId,
            'ok' => true,
        ]);
    }

    /**
     * Активирует подписку по успешной оплате звёздами
     *
     * @param  array<string, mixed>  $message
     */
    private function handleSuccessfulPayment(array $message): void
    {
        $payload = (string) ($message['successful_payment']['invoice_payload'] ?? '');
        $payment = ctype_digit($payload) ? PaymentRequest::find((int) $payload) : null;

        if ($payment !== null) {
            $this->subscriptions->confirm($payment);
            $chatId = (string) ($message['chat']['id'] ?? '');
            if ($chatId !== '') {
                $this->notifier->send($chatId, '✅ Оплата звёздами получена, подписка активирована. Спасибо!');
            }
        }
    }

    /**
     * Низкоуровневый вызов Bot API
     *
     * @param  array<string, mixed>  $params
     */
    private function botApi(string $method, array $params): void
    {
        $token = (string) config('services.telegram.bot_token', '');
        $apiUrl = (string) config('services.telegram.api_url', 'https://api.telegram.org');
        if ($token === '') {
            return;
        }

        $this->http->timeout(15)->asJson()
            ->post(rtrim($apiUrl, '/').'/bot'.$token.'/'.$method, $params);
    }
}
