<?php

declare(strict_types=1);

namespace Tests\Feature\Payments;

use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Models\PaymentRequest;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Payments\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

#[CoversClass(SubscriptionService::class)]
final class SubscriptionServiceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Подтверждение платежа активирует подписку на срок тарифа
     *
     * Ожидаемый результат: статус Confirmed, создана активная подписка на period_days
     */
    #[Test]
    public function test_confirm_activates_subscription(): void
    {
        $user = User::factory()->create();
        $plan = $this->premiumPlan();
        $request = $this->pendingRequest($user, $plan);

        app(SubscriptionService::class)->confirm($request);

        $this->assertSame(PaymentStatus::Confirmed, $request->fresh()->status);

        $subscription = Subscription::where('user_id', $user->id)->first();
        $this->assertNotNull($subscription);
        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertEqualsWithDelta(
            now()->addDays($plan->period_days)->timestamp,
            $subscription->ends_at->timestamp,
            5,
        );
    }

    /**
     * Повторное подтверждение не создаёт вторую подписку
     *
     * Ожидаемый результат: ровно одна подписка после двух вызовов confirm
     */
    #[Test]
    public function test_confirm_is_idempotent(): void
    {
        $user = User::factory()->create();
        $request = $this->pendingRequest($user, $this->premiumPlan());

        $service = app(SubscriptionService::class);
        $service->confirm($request);
        $service->confirm($request->fresh());

        $this->assertSame(1, Subscription::where('user_id', $user->id)->count());
    }

    /**
     * Новая подписка гасит прошлую активную
     *
     * Ожидаемый результат: прошлая подписка становится Expired, активна только новая
     */
    #[Test]
    public function test_new_subscription_expires_previous(): void
    {
        $user = User::factory()->create();
        $plan = $this->premiumPlan();

        app(SubscriptionService::class)->confirm($this->pendingRequest($user, $plan));
        app(SubscriptionService::class)->confirm($this->pendingRequest($user, $plan));

        $this->assertSame(1, Subscription::where('user_id', $user->id)
            ->where('status', SubscriptionStatus::Active->value)->count());
        $this->assertSame(1, Subscription::where('user_id', $user->id)
            ->where('status', SubscriptionStatus::Expired->value)->count());
    }

    private function premiumPlan(): Plan
    {
        return Plan::create([
            'slug' => 'premium',
            'name' => 'Premium',
            'price' => 299,
            'stars_price' => 150,
            'period_days' => 30,
            'filters_limit' => 20,
            'delay_minutes' => 0,
        ]);
    }

    private function pendingRequest(User $user, Plan $plan): PaymentRequest
    {
        return PaymentRequest::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'amount' => $plan->price,
            'status' => PaymentStatus::Pending,
            'gateway' => 'fake',
        ]);
    }
}
