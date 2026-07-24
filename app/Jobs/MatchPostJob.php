<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Filter;
use App\Models\MatchResult;
use App\Models\Post;
use App\Services\Matching\ClaudeMatcher;
use App\Services\Matching\KeywordPrefilter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Прогоняет один пост через все активные фильтры, следящие за его каналом:
 * пре-фильтр по ключам → Claude → сохранение результата → постановка рассылки.
 */
final class MatchPostJob implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly int $postId) {}

    public function handle(KeywordPrefilter $prefilter, ClaudeMatcher $matcher): void
    {
        $post = Post::with('channel')->find($this->postId);
        if ($post === null) {
            return;
        }

        /** @var iterable<Filter> $filters */
        $filters = $post->channel
            ->filters()
            ->where('filters.is_active', true)
            ->with('user')
            ->get();

        foreach ($filters as $filter) {
            // Уже оценивали этот пост данным фильтром — пропускаем (идемпотентность).
            if (MatchResult::where('post_id', $post->id)->where('filter_id', $filter->id)->exists()) {
                continue;
            }

            // Дешёвый пре-фильтр: не тратим вызов Claude на явно чужие посты.
            if (! $prefilter->passes($filter, $post)) {
                continue;
            }

            try {
                $decision = $matcher->match($filter, $post);
            } catch (\Throwable $e) {
                // Ошибку матчинга логируем и идём дальше — один битый фильтр
                // не должен ронять обработку всего поста.
                Log::error('Матчинг упал', [
                    'post_id' => $post->id,
                    'filter_id' => $filter->id,
                    'error' => $e->getMessage(),
                ]);

                continue;
            }

            $result = MatchResult::create([
                'post_id' => $post->id,
                'filter_id' => $filter->id,
                'matched' => $decision->matched,
                'reason' => $decision->reason,
                'model' => $decision->model,
            ]);

            if ($decision->matched) {
                NotifyMatchJob::dispatch($result->id)
                    ->delay(now()->addMinutes($filter->delay_minutes));
            }
        }
    }
}
