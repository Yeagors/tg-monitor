<?php

declare(strict_types=1);

namespace App\Services\Matching;

/**
 * Решение матчера: подходит ли пост под фильтр + объяснение.
 */
final readonly class MatchDecision
{
    public function __construct(
        public bool $matched,
        public string $reason,
        public string $model,
    ) {}
}
