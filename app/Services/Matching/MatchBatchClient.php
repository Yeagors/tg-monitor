<?php

declare(strict_types=1);

namespace App\Services\Matching;

use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\PendingRequest;

/**
 * Клиент Anthropic Message Batches API (−50% к цене, асинхронно).
 * Docs: https://platform.claude.com/docs/en/build-with-claude/batch-processing
 */
final class MatchBatchClient
{
    public function __construct(
        private readonly HttpFactory $http,
        private readonly string $apiKey,
        private readonly string $baseUrl,
        private readonly string $version,
        private readonly int $timeout,
    ) {}

    public function isConfigured(): bool
    {
        return $this->apiKey !== '';
    }

    /**
     * Отправляет батч запросов, возвращает его ID.
     *
     * @param  array<int, array{custom_id: string, params: array<string, mixed>}>  $requests
     *
     * @throws MatcherException
     */
    public function submit(array $requests): string
    {
        $response = $this->request()->post('/v1/messages/batches', ['requests' => $requests]);

        if ($response->failed()) {
            throw new MatcherException('Batch submit failed '.$response->status().': '.$response->body());
        }

        return (string) $response->json('id');
    }

    /**
     * Возвращает статус батча
     *
     * @return array<string, mixed>
     *
     * @throws MatcherException
     */
    public function retrieve(string $batchId): array
    {
        $response = $this->request()->get('/v1/messages/batches/'.$batchId);

        if ($response->failed()) {
            throw new MatcherException('Batch retrieve failed '.$response->status().': '.$response->body());
        }

        return (array) $response->json();
    }

    /**
     * Скачивает и разбирает результаты завершённого батча (JSONL).
     *
     * @return array<int, array<string, mixed>>
     *
     * @throws MatcherException
     */
    public function results(string $resultsUrl): array
    {
        $response = $this->request()->get($resultsUrl);

        if ($response->failed()) {
            throw new MatcherException('Batch results failed '.$response->status().': '.$response->body());
        }

        $lines = preg_split('/\r?\n/', trim($response->body())) ?: [];

        return array_values(array_filter(array_map(
            static fn (string $line): ?array => $line === '' ? null : json_decode($line, true),
            $lines,
        )));
    }

    private function request(): PendingRequest
    {
        return $this->http
            ->baseUrl(rtrim($this->baseUrl, '/'))
            ->timeout($this->timeout)
            ->withHeaders([
                'x-api-key' => $this->apiKey,
                'anthropic-version' => $this->version,
                'content-type' => 'application/json',
            ]);
    }
}
