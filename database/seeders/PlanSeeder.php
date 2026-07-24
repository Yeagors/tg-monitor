<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

/**
 * Тарифы: Free (дефолт) и Premium. Идемпотентный.
 */
final class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'slug' => 'free',
                'name' => 'Free',
                'price' => 0,
                'stars_price' => 0,
                'period_days' => 3650,
                'filters_limit' => 1,
                'delay_minutes' => 10,
            ],
            [
                'slug' => 'premium',
                'name' => 'Premium',
                'price' => 299,
                'stars_price' => 150,
                'period_days' => 30,
                'filters_limit' => 20,
                'delay_minutes' => 0,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(['slug' => $plan['slug']], $plan);
        }
    }
}
