<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Наполняет БД базовыми данными
     */
    public function run(): void
    {
        $this->call([
            PlanSeeder::class,
            CarResaleChannelsSeeder::class,
            DemoSeeder::class,
        ]);
    }
}
