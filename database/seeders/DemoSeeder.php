<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Niche;
use App\Enums\SubscriptionStatus;
use App\Models\Channel;
use App\Models\Filter;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Демо-данные для ручной проверки конвейера: пользователь, канал и фильтр
 * под нишу «продажа авто». Идемпотентный — повторный запуск не плодит дубли.
 */
final class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'demo@tg-monitor.test'],
            [
                'name' => 'Демо-пользователь',
                'password' => Hash::make('password'),
            ],
        );

        $channel = Channel::firstOrCreate(
            ['title' => 'Продажа авто МСК'],
            ['username' => 'demo_cars_msk', 'is_active' => true],
        );

        $filter = Filter::firstOrCreate(
            ['user_id' => $user->id, 'name' => 'Camry до 2 млн, Москва'],
            [
                'niche' => Niche::Sale,
                'criteria' => 'Toyota Camry не старше 2017 года, цена до 2 000 000 ₽, '
                    .'Москва или Московская область, без ДТП, желательно один владелец, не перекуп.',
                'keywords' => ['camry', 'камри', 'тойота', 'toyota'],
                'is_active' => true,
                'delay_minutes' => 0,
            ],
        );

        // Привязываем демо-фильтр к демо-каналу и к главному каналу ниши (Лекс Авто),
        // если он засеян CarResaleChannelsSeeder.
        $channelIds = [$channel->id];
        $lex = Channel::where('title', 'Тачки от Лекс Авто')->first();
        if ($lex !== null) {
            $channelIds[] = $lex->id;
        }
        $filter->channels()->syncWithoutDetaching($channelIds);

        // Активная подписка на real-time тариф — чтобы демо матчилось сразу
        // (без неё пользователь на Free уходит в Batch).
        $prime = Plan::where('slug', 'prime')->first();
        if ($prime !== null && $user->activeSubscription() === null) {
            Subscription::create([
                'user_id' => $user->id,
                'plan_id' => $prime->id,
                'status' => SubscriptionStatus::Active,
                'starts_at' => now(),
                'ends_at' => now()->addYear(),
            ]);
        }

        $this->command?->info('Демо-данные готовы: '
            ."user={$user->id}, channel={$channel->id}, filter={$filter->id}");
    }
}
