<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\PendingEvaluation;
use App\Services\Matching\ClaudeMatcher;
use App\Services\Matching\MatchBatchClient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Собирает накопленные отложенные оценки и отправляет их одним батчем в Anthropic.
 * Запускается по расписанию (каждые несколько минут).
 */
final class SubmitMatchBatchCommand extends Command
{
    protected $signature = 'matching:submit-batch {--limit=1000 : Максимум оценок в одном батче}';

    protected $description = 'Отправить отложенные оценки в Anthropic Batch API';

    public function handle(ClaudeMatcher $matcher, MatchBatchClient $batch): int
    {
        if (! $batch->isConfigured()) {
            $this->warn('ANTHROPIC_API_KEY не задан — Batch недоступен.');

            return self::SUCCESS;
        }

        $pending = PendingEvaluation::where('status', 'queued')
            ->with(['post', 'filter'])
            ->limit((int) $this->option('limit'))
            ->get();

        if ($pending->isEmpty()) {
            $this->line('Очередь пуста.');

            return self::SUCCESS;
        }

        $requests = [];
        $ids = [];
        foreach ($pending as $item) {
            // Пост или фильтр могли удалить — снимаем такую оценку с очереди.
            if ($item->post === null || $item->filter === null) {
                $item->delete();

                continue;
            }

            $requests[] = [
                'custom_id' => 'eval-'.$item->id,
                'params' => $matcher->buildParams($item->filter, $item->post),
            ];
            $ids[] = $item->id;
        }

        if ($requests === []) {
            return self::SUCCESS;
        }

        try {
            $batchId = $batch->submit($requests);
        } catch (Throwable $e) {
            Log::error('Не удалось отправить батч', ['error' => $e->getMessage()]);
            $this->error('Ошибка отправки батча: '.$e->getMessage());

            return self::FAILURE;
        }

        PendingEvaluation::whereIn('id', $ids)->update(['status' => 'submitted', 'batch_id' => $batchId]);

        $this->info('Отправлен батч '.$batchId.' на '.count($requests).' оценок.');

        return self::SUCCESS;
    }
}
