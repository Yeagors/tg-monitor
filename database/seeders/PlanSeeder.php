<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

/**
 * Тарифная линейка. Идемпотентный (updateOrCreate по slug).
 *
 * Экономика (Claude Haiku 4.5, $1/$5 за млн токенов, ~0.13 ₽ за оценку поста
 * в реальном времени / ~0.065 ₽ через Batch API):
 *   - free   — пол после демо, чтобы продукт что-то делал бесплатно и вёл к апгрейду;
 *   - demo   — 1 день без ограничений, разовая себестоимость ~30 ₽/пользователь;
 *   - start  — задержка 10 мин ⇒ матчинг через Batch API (−50% к стоимости Claude);
 *   - опыт/прайм — мгновенно (real-time).
 * Подробный расчёт и маржа — в артефакте «Ценообразование tg-monitor».
 */
final class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            // Постоянный бесплатный пол (после истечения демо).
            [
                'slug' => 'free',
                'name' => 'Free',
                'price' => 0,
                'stars_price' => 0,
                'period_days' => 3650,
                'channels_limit' => 1,
                'filters_limit' => 1,
                'delay_minutes' => 30,
                'monthly_realtime_quota' => 0,
            ],
            // Демо: 1 день без ограничений (выдаётся при регистрации).
            [
                'slug' => 'demo',
                'name' => 'Демо',
                'price' => 0,
                'stars_price' => 0,
                'period_days' => 1,
                'channels_limit' => 999,
                'filters_limit' => 999,
                'delay_minutes' => 0,
                'monthly_realtime_quota' => 3000,
            ],
            // Старт — «почти бесплатно». Задержка 10 мин ⇒ Batch API.
            [
                'slug' => 'start',
                'name' => 'Старт',
                'price' => 299,
                'stars_price' => 200,
                'period_days' => 30,
                'channels_limit' => 5,
                'filters_limit' => 3,
                'delay_minutes' => 10,
                'monthly_realtime_quota' => 0,
            ],
            // Опыт — мгновенно, real-time до квоты, дальше Batch.
            [
                'slug' => 'experience',
                'name' => 'Опыт',
                'price' => 599,
                'stars_price' => 400,
                'period_days' => 30,
                'channels_limit' => 15,
                'filters_limit' => 10,
                'delay_minutes' => 0,
                'monthly_realtime_quota' => 4000,
            ],
            // Прайм эра — «безлимит» с fair-use, приоритет, мгновенно.
            [
                'slug' => 'prime',
                'name' => 'Прайм эра',
                'price' => 990,
                'stars_price' => 650,
                'period_days' => 30,
                'channels_limit' => 40,
                'filters_limit' => 25,
                'delay_minutes' => 0,
                'monthly_realtime_quota' => 8000,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(['slug' => $plan['slug']], $plan);
        }
    }
}
