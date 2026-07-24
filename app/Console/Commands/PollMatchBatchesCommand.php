<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\NotifyMatchJob;
use App\Models\MatchResult;
use App\Models\PendingEvaluation;
use App\Services\Matching\ClaudeMatcher;
use App\Services\Matching\EvaluationRouter;
use App\Services\Matching\MatchBatchClient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Опрашивает отправленные батчи; для завершённых разбирает результаты,
 * создаёт MatchResult и ставит рассылку. Запускается по расписанию.
 */
final class PollMatchBatchesCommand extends Command
{
    protected $signature = 'matching:poll-batches';

    protected $description = 'Опросить батчи Anthropic и обработать завершённые';

    public function handle(ClaudeMatcher $matcher, MatchBatchClient $batch, EvaluationRouter $router): int
    {
        if (! $batch->isConfigured()) {
            return self::SUCCESS;
        }

        $batchIds = PendingEvaluation::where('status', 'submitted')
            ->whereNotNull('batch_id')
            ->distinct()
            ->pluck('batch_id');

        foreach ($batchIds as $batchId) {
            try {
                $this->processBatch($matcher, $batch, $router, (string) $batchId);
            } catch (Throwable $e) {
                Log::error('Ошибка обработки батча', ['batch_id' => $batchId, 'error' => $e->getMessage()]);
            }
        }

        return self::SUCCESS;
    }

    /**
     * Обрабатывает один батч, если он завершён
     */
    private function processBatch(ClaudeMatcher $matcher, MatchBatchClient $batch, EvaluationRouter $router, string $batchId): void
    {
        $info = $batch->retrieve($batchId);
        if (($info['processing_status'] ?? '') !== 'ended') {
            return; // ещё считается
        }

        $resultsUrl = (string) ($info['results_url'] ?? '');
        if ($resultsUrl === '') {
            return;
        }

        foreach ($batch->results($resultsUrl) as $line) {
            $this->handleResult($matcher, $router, (array) $line);
        }
    }

    /**
     * Разбирает одну строку результата батча
     *
     * @param  array<string, mixed>  $line
     */
    private function handleResult(ClaudeMatcher $matcher, EvaluationRouter $router, array $line): void
    {
        $customId = (string) ($line['custom_id'] ?? '');
        $pendingId = (int) str_replace('eval-', '', $customId);
        $pending = $pendingId ? PendingEvaluation::with('filter.user')->find($pendingId) : null;
        if ($pending === null) {
            return;
        }

        $result = $line['result'] ?? [];
        if (($result['type'] ?? '') !== 'succeeded') {
            Log::warning('Оценка в батче не удалась', ['custom_id' => $customId, 'type' => $result['type'] ?? '?']);
            $pending->delete();

            return;
        }

        try {
            $decision = $matcher->parse($result['message'] ?? []);
        } catch (Throwable $e) {
            Log::error('Не разобрать результат батча', ['custom_id' => $customId, 'error' => $e->getMessage()]);
            $pending->delete();

            return;
        }

        // Идемпотентность: результат мог уже прийти.
        if (! MatchResult::where('post_id', $pending->post_id)->where('filter_id', $pending->filter_id)->exists()) {
            $matchResult = MatchResult::create([
                'post_id' => $pending->post_id,
                'filter_id' => $pending->filter_id,
                'matched' => $decision->matched,
                'reason' => $decision->reason,
                'model' => $decision->model,
            ]);

            if ($pending->filter?->user !== null) {
                $router->recordBatch($pending->filter->user);
            }

            if ($decision->matched) {
                NotifyMatchJob::dispatch($matchResult->id);
            }
        }

        $pending->delete();
    }
}
