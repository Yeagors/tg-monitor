<?php

declare(strict_types=1);

namespace Tests\Feature\Matching;

use App\Console\Commands\PollMatchBatchesCommand;
use App\Console\Commands\SubmitMatchBatchCommand;
use App\Enums\SubscriptionStatus;
use App\Jobs\MatchPostJob;
use App\Models\Channel;
use App\Models\Filter;
use App\Models\MatchResult;
use App\Models\PendingEvaluation;
use App\Models\Plan;
use App\Models\Post;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use Tests\TestCase;

#[CoversClass(SubmitMatchBatchCommand::class)]
#[UsesClass(PollMatchBatchesCommand::class)]
#[UsesClass(MatchPostJob::class)]
final class BatchMatchingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Полный Batch-конвейер: пост на тарифе с задержкой уходит в очередь,
     * команда отправляет батч, опрос разбирает результат и создаёт совпадение
     *
     * Ожидаемый результат: PendingEvaluation → submitted → MatchResult(matched) + очередь очищена
     */
    #[Test]
    public function test_delayed_tier_post_flows_through_batch(): void
    {
        config(['services.anthropic.key' => 'test-key']);

        $user = $this->userOnDelayedPlan();
        $channel = Channel::create(['title' => 'Авто', 'is_active' => true]);
        $filter = Filter::create([
            'user_id' => $user->id,
            'name' => 'Camry',
            'niche' => 'sale',
            'criteria' => 'Toyota Camry до 2 млн',
            'keywords' => ['camry'],
            'is_active' => true,
        ]);
        $filter->channels()->attach($channel->id);

        $post = Post::create([
            'channel_id' => $channel->id,
            'tg_message_id' => 1,
            'text' => 'Продам Toyota Camry 2019, 1.8 млн',
        ]);

        // 1. Матчинг поста: тариф с задержкой ⇒ в очередь Batch, без real-time вызова.
        MatchPostJob::dispatchSync($post->id);

        $this->assertSame(0, MatchResult::count());
        $pending = PendingEvaluation::firstOrFail();
        $this->assertSame('queued', $pending->status);

        // 2. Отправка батча.
        Http::fake(['*/v1/messages/batches' => Http::response(['id' => 'batch_123'])]);
        $this->artisan('matching:submit-batch')->assertSuccessful();

        $pending->refresh();
        $this->assertSame('submitted', $pending->status);
        $this->assertSame('batch_123', $pending->batch_id);

        // 3. Опрос завершённого батча и разбор результата.
        $jsonl = json_encode([
            'custom_id' => 'eval-'.$pending->id,
            'result' => [
                'type' => 'succeeded',
                'message' => [
                    'model' => 'claude-haiku-4-5',
                    'content' => [[
                        'type' => 'tool_use',
                        'name' => 'record_decision',
                        'input' => ['matched' => true, 'reason' => 'Camry в бюджете'],
                    ]],
                ],
            ],
        ]);

        Http::fake([
            '*/batches/batch_123/results' => Http::response($jsonl),
            '*/batches/batch_123' => Http::response([
                'processing_status' => 'ended',
                'results_url' => 'https://api.anthropic.com/v1/messages/batches/batch_123/results',
            ]),
        ]);

        $this->artisan('matching:poll-batches')->assertSuccessful();

        $result = MatchResult::firstOrFail();
        $this->assertTrue($result->matched);
        $this->assertSame('Camry в бюджете', $result->reason);
        $this->assertSame(0, PendingEvaluation::count());
    }

    private function userOnDelayedPlan(): User
    {
        $user = User::factory()->create();
        $plan = Plan::create([
            'slug' => 'start',
            'name' => 'Старт',
            'price' => 299,
            'stars_price' => 200,
            'period_days' => 30,
            'channels_limit' => 5,
            'filters_limit' => 3,
            'delay_minutes' => 10,
            'monthly_realtime_quota' => 0,
        ]);
        Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'status' => SubscriptionStatus::Active,
            'starts_at' => now(),
            'ends_at' => now()->addMonth(),
        ]);

        return $user;
    }
}
