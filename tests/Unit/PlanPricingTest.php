<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Plan;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Plan::class)]
final class PlanPricingTest extends TestCase
{
    /**
     * Годовая цена = 12 месяцев со скидкой 20% (2 месяца в подарок)
     *
     * Ожидаемый результат: 299 → 2870.4 ₽/год; помесячно без изменений
     */
    #[Test]
    public function test_annual_price_applies_20_percent_discount(): void
    {
        $plan = new Plan(['price' => 299, 'stars_price' => 200, 'period_days' => 30]);

        $this->assertSame(299.0, $plan->priceFor('monthly'));
        $this->assertSame(2870.4, $plan->priceFor('annual'));
    }

    /**
     * Годовая цена в Stars тоже со скидкой 20%
     *
     * Ожидаемый результат: 200 ⭐/мес → 1920 ⭐/год
     */
    #[Test]
    public function test_annual_stars_apply_discount(): void
    {
        $plan = new Plan(['price' => 299, 'stars_price' => 200, 'period_days' => 30]);

        $this->assertSame(200, $plan->starsFor('monthly'));
        $this->assertSame(1920, $plan->starsFor('annual'));
    }

    /**
     * Срок подписки: 365 дней за год, period_days за месяц
     *
     * Ожидаемый результат: annual = 365, monthly = 30
     */
    #[Test]
    public function test_days_for_period(): void
    {
        $plan = new Plan(['price' => 299, 'stars_price' => 200, 'period_days' => 30]);

        $this->assertSame(30, $plan->daysFor('monthly'));
        $this->assertSame(365, $plan->daysFor('annual'));
    }
}
