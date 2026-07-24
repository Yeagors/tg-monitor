<?php

declare(strict_types=1);

namespace App\Services\Matching;

use App\Models\Filter;
use App\Models\Post;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\PendingRequest;

/**
 * Матчер на Claude: принимает фильтр пользователя (критерии на естественном
 * языке) и текст объявления → возвращает решение «подходит/нет + причина».
 *
 * Structured output получаем через tool-calling: заставляем модель вызвать
 * инструмент record_decision со строгой схемой, поэтому парсинг детерминирован.
 */
final class ClaudeMatcher
{
    public function __construct(
        private readonly HttpFactory $http,
        private readonly string $apiKey,
        private readonly string $baseUrl,
        private readonly string $model,
        private readonly string $version,
        private readonly int $maxTokens,
        private readonly int $timeout,
    ) {}

    /**
     * Оценивает пост относительно фильтра
     *
     * @throws MatcherException
     */
    public function match(Filter $filter, Post $post): MatchDecision
    {
        if ($this->apiKey === '') {
            throw new MatcherException(
                'ANTHROPIC_API_KEY не задан. Пропиши ключ в .env, чтобы включить матчинг.'
            );
        }

        $response = $this->request()->post('/v1/messages', $this->buildParams($filter, $post));

        if ($response->failed()) {
            throw new MatcherException(
                'Anthropic API вернул ошибку '.$response->status().': '.$response->body()
            );
        }

        return $this->parse($response->json());
    }

    /**
     * Собирает тело запроса messages.create (переиспользуется real-time и Batch путями)
     *
     * @return array<string, mixed>
     */
    public function buildParams(Filter $filter, Post $post): array
    {
        return [
            'model' => $this->model,
            'max_tokens' => $this->maxTokens,
            'system' => $this->systemPrompt(),
            'tools' => [$this->decisionTool()],
            'tool_choice' => ['type' => 'tool', 'name' => 'record_decision'],
            'messages' => [[
                'role' => 'user',
                'content' => $this->userPrompt($filter, $post),
            ]],
        ];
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

    /**
     * Достаёт решение из tool_use-блока ответа (message из real-time или Batch)
     *
     * @param  array<string, mixed>|null  $payload
     *
     * @throws MatcherException
     */
    public function parse(?array $payload): MatchDecision
    {
        $blocks = $payload['content'] ?? [];
        foreach ($blocks as $block) {
            if (($block['type'] ?? null) === 'tool_use' && ($block['name'] ?? null) === 'record_decision') {
                $input = $block['input'] ?? [];

                return new MatchDecision(
                    matched: (bool) ($input['matched'] ?? false),
                    reason: trim((string) ($input['reason'] ?? '')),
                    model: (string) ($payload['model'] ?? $this->model),
                );
            }
        }

        throw new MatcherException('Не удалось разобрать ответ модели: '.json_encode($payload));
    }

    private function systemPrompt(): string
    {
        return <<<'PROMPT'
        Ты — точный фильтр объявлений. Тебе дают критерии пользователя (на естественном
        языке) и текст одного объявления из Telegram-канала. Реши, подходит ли объявление
        под ВСЕ существенные критерии пользователя.

        Правила:
        - Понимай смысл, а не только ключевые слова: синонимы, опечатки, сокращения,
          неструктурированный текст, косвенные признаки («рядом с метро», «срочно», «торг»).
        - Если явно нарушен хотя бы один жёсткий критерий (цена выше лимита, не тот город,
          не та модель, не то состояние) — matched=false.
        - Если данных не хватает, но противоречий нет и объявление правдоподобно подходит —
          лучше matched=true (пользователь сам решит), но отметь неопределённость в reason.
        - reason — одно короткое предложение на русском, по существу.

        Всегда отвечай ТОЛЬКО вызовом инструмента record_decision.
        PROMPT;
    }

    private function userPrompt(Filter $filter, Post $post): string
    {
        $niche = $filter->niche?->label() ?? 'объявления';

        return "Ниша: {$niche}\n\n"
            ."Критерии пользователя:\n{$filter->criteria}\n\n"
            ."Текст объявления:\n".trim((string) $post->text);
    }

    /**
     * Схема инструмента для structured output
     *
     * @return array<string, mixed>
     */
    private function decisionTool(): array
    {
        return [
            'name' => 'record_decision',
            'description' => 'Записать решение: подходит ли объявление под критерии пользователя.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'matched' => [
                        'type' => 'boolean',
                        'description' => 'true, если объявление подходит под все существенные критерии',
                    ],
                    'reason' => [
                        'type' => 'string',
                        'description' => 'Короткое объяснение решения на русском (одно предложение)',
                    ],
                ],
                'required' => ['matched', 'reason'],
            ],
        ];
    }
}
