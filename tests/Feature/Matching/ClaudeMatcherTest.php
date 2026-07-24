<?php

declare(strict_types=1);

namespace Tests\Feature\Matching;

use App\Enums\Niche;
use App\Models\Filter;
use App\Models\Post;
use App\Services\Matching\ClaudeMatcher;
use App\Services\Matching\MatcherException;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

#[CoversClass(ClaudeMatcher::class)]
final class ClaudeMatcherTest extends TestCase
{
    /**
     * Разбирает tool_use-ответ модели в решение matched=true
     *
     * Ожидаемый результат: matched=true, reason из инструмента, модель проброшена
     */
    #[Test]
    public function test_returns_positive_decision_from_tool_use(): void
    {
        config(['services.anthropic.key' => 'test-key']);

        Http::fake([
            '*/v1/messages' => Http::response([
                'model' => 'claude-haiku-4-5-20251001',
                'content' => [[
                    'type' => 'tool_use',
                    'name' => 'record_decision',
                    'input' => ['matched' => true, 'reason' => 'Camry 2019 в Москве, цена в лимите'],
                ]],
            ]),
        ]);

        $decision = app(ClaudeMatcher::class)->match($this->makeFilter(), $this->makePost(
            'Продам Toyota Camry 2019, 1.85 млн, Москва, один владелец, без ДТП'
        ));

        $this->assertTrue($decision->matched);
        $this->assertSame('Camry 2019 в Москве, цена в лимите', $decision->reason);
        $this->assertSame('claude-haiku-4-5-20251001', $decision->model);
    }

    /**
     * Разбирает tool_use-ответ модели в решение matched=false
     *
     * Ожидаемый результат: matched=false с объяснением
     */
    #[Test]
    public function test_returns_negative_decision_from_tool_use(): void
    {
        config(['services.anthropic.key' => 'test-key']);

        Http::fake([
            '*/v1/messages' => Http::response([
                'model' => 'claude-haiku-4-5-20251001',
                'content' => [[
                    'type' => 'tool_use',
                    'name' => 'record_decision',
                    'input' => ['matched' => false, 'reason' => 'Не тот город: Казань'],
                ]],
            ]),
        ]);

        $decision = app(ClaudeMatcher::class)->match($this->makeFilter(), $this->makePost(
            'Toyota Camry 2019, Казань'
        ));

        $this->assertFalse($decision->matched);
        $this->assertSame('Не тот город: Казань', $decision->reason);
    }

    /**
     * Без API-ключа матчер падает доменным исключением
     *
     * Ожидаемый результат: выброшено MatcherException
     */
    #[Test]
    public function test_throws_without_api_key(): void
    {
        config(['services.anthropic.key' => '']);

        $this->expectException(MatcherException::class);

        app(ClaudeMatcher::class)->match($this->makeFilter(), $this->makePost('любой текст'));
    }

    /**
     * Ошибка API (500) превращается в доменное исключение
     *
     * Ожидаемый результат: выброшено MatcherException со статусом
     */
    #[Test]
    public function test_throws_on_api_error(): void
    {
        config(['services.anthropic.key' => 'test-key']);

        Http::fake(['*/v1/messages' => Http::response('server error', 500)]);

        $this->expectException(MatcherException::class);

        app(ClaudeMatcher::class)->match($this->makeFilter(), $this->makePost('любой текст'));
    }

    private function makeFilter(): Filter
    {
        return new Filter([
            'name' => 'Camry до 2 млн',
            'niche' => Niche::Sale->value,
            'criteria' => 'Toyota Camry не старше 2017, до 2 млн, Москва, без ДТП',
        ]);
    }

    private function makePost(string $text): Post
    {
        return new Post(['text' => $text]);
    }
}
