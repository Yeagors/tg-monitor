<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\MatchResult;
use App\Services\Telegram\TelegramNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Отправляет пользователю уведомление о совпавшем объявлении.
 */
final class NotifyMatchJob implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly int $matchResultId) {}

    public function handle(TelegramNotifier $notifier): void
    {
        $result = MatchResult::with(['post.channel', 'filter.user'])->find($this->matchResultId);
        if ($result === null || $result->notified_at !== null || ! $result->matched) {
            return;
        }

        $user = $result->filter->user;
        $chatId = $user->telegram_chat_id;
        if (empty($chatId)) {
            // Пользователь ещё не подключил бота — уведомлять некуда.
            return;
        }

        try {
            $notifier->send($chatId, $this->buildMessage($result));
        } catch (\Throwable $e) {
            Log::error('Не удалось отправить уведомление', [
                'match_result_id' => $result->id,
                'error' => $e->getMessage(),
            ]);

            return;
        }

        $result->notified_at = now();
        $result->save();
    }

    private function buildMessage(MatchResult $result): string
    {
        $post = $result->post;
        $filter = $result->filter;

        $channelTitle = e($post->channel->title);
        $filterName = e($filter->name);
        $reason = e($result->reason);
        $text = e(mb_strimwidth((string) $post->text, 0, 500, '…'));

        $message = "🔔 <b>Совпадение по фильтру «{$filterName}»</b>\n"
            ."📢 Канал: {$channelTitle}\n"
            ."💡 Почему подходит: {$reason}\n\n"
            ."{$text}";

        if (! empty($post->link)) {
            $message .= "\n\n🔗 ".e($post->link);
        }

        return $message;
    }
}
