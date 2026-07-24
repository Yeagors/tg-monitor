<?php

declare(strict_types=1);

namespace App\Services\Matching;

use App\Models\EvaluationUsage;
use App\Models\Plan;
use App\Models\User;

/**
 * Решает, как оценивать пост: real-time или через Batch API, и ведёт учёт квот.
 *
 * Правила:
 *   - тариф с задержкой (delay_minutes > 0) → всегда Batch (дешевле, задержка согласована);
 *   - real-time тариф → real-time, пока не исчерпана месячная квота; сверх — Batch.
 */
final class EvaluationRouter
{
    /**
     * Возвращает true, если пост нужно отправить в Batch (а не оценивать сразу)
     */
    public function shouldUseBatch(User $user, Plan $plan): bool
    {
        if ($plan->delay_minutes > 0) {
            return true;
        }

        $quota = (int) $plan->monthly_realtime_quota;
        if ($quota <= 0) {
            return false; // квота не задана — считаем real-time безлимитным
        }

        return $this->realtimeUsed($user) >= $quota;
    }

    /**
     * Сколько real-time оценок использовано в текущем месяце
     */
    public function realtimeUsed(User $user, ?string $period = null): int
    {
        $period ??= $this->currentPeriod();

        return (int) EvaluationUsage::where('user_id', $user->id)
            ->where('period', $period)
            ->value('realtime_count');
    }

    /**
     * Инкрементирует счётчик real-time оценок
     */
    public function recordRealtime(User $user): void
    {
        $this->counter($user)->increment('realtime_count');
    }

    /**
     * Инкрементирует счётчик Batch-оценок
     */
    public function recordBatch(User $user): void
    {
        $this->counter($user)->increment('batch_count');
    }

    /**
     * Текущий период вида YYYY-MM
     */
    public function currentPeriod(): string
    {
        return now()->format('Y-m');
    }

    /**
     * Возвращает (создавая при необходимости) счётчик за текущий месяц
     */
    private function counter(User $user): EvaluationUsage
    {
        return EvaluationUsage::firstOrCreate([
            'user_id' => $user->id,
            'period' => $this->currentPeriod(),
        ]);
    }
}
