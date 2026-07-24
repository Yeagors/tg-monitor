<?php

declare(strict_types=1);

namespace App\Services\Ingestion;

use App\Jobs\MatchPostJob;
use App\Models\Channel;
use App\Models\Post;
use Carbon\CarbonInterface;

/**
 * Единая точка приёма постов: дедуплицирует по (channel, message_id) и ставит
 * новый пост в очередь на матчинг. Используется и userbot-слушателем, и демо-командой.
 */
final class PostIngestor
{
    /**
     * Принимает пост канала. Возвращает Post; для нового поста ставит MatchPostJob.
     *
     * @param  array<string, mixed>  $raw
     */
    public function ingest(
        Channel $channel,
        int $messageId,
        ?string $text,
        ?string $link = null,
        ?CarbonInterface $postedAt = null,
        array $raw = [],
    ): Post {
        /** @var Post $post */
        $post = Post::firstOrCreate(
            [
                'channel_id' => $channel->id,
                'tg_message_id' => $messageId,
            ],
            [
                'text' => $text,
                'link' => $link ?? $this->guessLink($channel, $messageId),
                'posted_at' => $postedAt,
                'raw' => $raw,
            ],
        );

        if ($post->wasRecentlyCreated) {
            MatchPostJob::dispatch($post->id);
        }

        return $post;
    }

    /**
     * Строит ссылку на пост для публичного канала (t.me/username/id)
     */
    private function guessLink(Channel $channel, int $messageId): ?string
    {
        if (empty($channel->username)) {
            return null;
        }

        return 'https://t.me/'.ltrim($channel->username, '@').'/'.$messageId;
    }
}
