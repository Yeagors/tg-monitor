<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\MatchPostJob;
use App\Models\Channel;
use App\Models\MatchResult;
use App\Models\Post;
use Illuminate\Console\Command;

/**
 * Демо-команда: скармливает тестовый пост и синхронно прогоняет весь конвейер
 * (пре-фильтр → Claude → результат → рассылка) без userbot-слушателя.
 *
 * Пример:
 *   php artisan tg:demo-post --channel="Продажа авто МСК" \
 *     --text="Продам Toyota Camry 2019, 1.85 млн, Москва, один владелец, без ДТП"
 */
final class DemoPostCommand extends Command
{
    protected $signature = 'tg:demo-post
        {--channel=Демо-канал : Название канала (создастся, если нет)}
        {--text= : Текст объявления}
        {--message-id= : ID сообщения (по умолчанию — случайный)}';

    protected $description = 'Прогнать тестовый пост через конвейер матчинга (без слушателя)';

    public function handle(): int
    {
        $text = (string) $this->option('text');
        if (trim($text) === '') {
            $this->error('Укажи текст объявления через --text="..."');

            return self::FAILURE;
        }

        $channel = Channel::firstOrCreate(
            ['title' => (string) $this->option('channel')],
            ['is_active' => true],
        );

        $filterCount = $channel->filters()->where('filters.is_active', true)->count();
        if ($filterCount === 0) {
            $this->warn("У канала «{$channel->title}» нет активных фильтров — сопоставлять не с чем.");
            $this->line('Подсказка: создай фильтр и привяжи его к этому каналу (channel_id='.$channel->id.').');
        }

        $messageId = (int) ($this->option('message-id') ?: random_int(100000, 999999));

        $post = Post::firstOrCreate(
            ['channel_id' => $channel->id, 'tg_message_id' => $messageId],
            ['text' => $text, 'posted_at' => now()],
        );

        $this->info("Пост #{$post->id} в канале «{$channel->title}» — запускаю матчинг...");

        // Синхронно, чтобы сразу увидеть результат (в проде это делает очередь).
        MatchPostJob::dispatchSync($post->id);

        $results = MatchResult::with('filter')
            ->where('post_id', $post->id)
            ->get();

        if ($results->isEmpty()) {
            $this->line('Ни один фильтр не прошёл пре-фильтр (или фильтров нет).');

            return self::SUCCESS;
        }

        $this->table(
            ['Фильтр', 'Подходит', 'Причина', 'Модель'],
            $results->map(fn (MatchResult $r): array => [
                $r->filter->name,
                $r->matched ? '✅ да' : '❌ нет',
                $r->reason,
                $r->model,
            ])->all(),
        );

        return self::SUCCESS;
    }
}
