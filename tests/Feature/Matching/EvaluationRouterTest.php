<?php

declare(strict_types=1);

namespace Tests\Feature\Matching;

use App\Models\Plan;
use App\Models\User;
use App\Services\Matching\EvaluationRouter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

#[CoversClass(EvaluationRouter::class)]
final class EvaluationRouterTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Тариф с задержкой всегда уходит в Batch
     *
     * Ожидаемый результат: shouldUseBatch = true независимо от квоты
     */
    #[Test]
    public function test_delayed_plan_always_uses_batch(): void
    {
        $user = User::factory()->create();
        $plan = new Plan(['delay_minutes' => 10, 'monthly_realtime_quota' => 9999]);

        $this->assertTrue(app(EvaluationRouter::class)->shouldUseBatch($user, $plan));
    }

    /**
     * Real-time тариф в пределах квоты матчит сразу
     *
     * Ожидаемый результат: shouldUseBatch = false, пока не исчерпана квота
     */
    #[Test]
    public function test_realtime_plan_within_quota_uses_realtime(): void
    {
        $user = User::factory()->create();
        $plan = new Plan(['delay_minutes' => 0, 'monthly_realtime_quota' => 5]);

        $this->assertFalse(app(EvaluationRouter::class)->shouldUseBatch($user, $plan));
    }

    /**
     * По исчерпании квоты real-time тариф уходит в Batch
     *
     * Ожидаемый результат: после N записей real-time (N=квота) shouldUseBatch = true
     */
    #[Test]
    public function test_realtime_plan_over_quota_falls_back_to_batch(): void
    {
        $user = User::factory()->create();
        $plan = new Plan(['delay_minutes' => 0, 'monthly_realtime_quota' => 3]);
        $router = app(EvaluationRouter::class);

        for ($i = 0; $i < 3; $i++) {
            $router->recordRealtime($user);
        }

        $this->assertSame(3, $router->realtimeUsed($user));
        $this->assertTrue($router->shouldUseBatch($user, $plan));
    }
}
