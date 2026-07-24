<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Channel;
use Illuminate\Database\Seeder;

/**
 * Каналы по перепродаже авто. Главный — «Тачки от Лекс Авто».
 * Идемпотентный: ключ дедупликации — title.
 *
 * ВАЖНО: перед запуском слушателя сверь точные @username (они могли смениться).
 * tg_id заполнять руками не нужно — userbot резолвит его при вступлении в канал,
 * поэтому здесь tg_id = null. Отключённые/непроверенные каналы можно оставить
 * is_active = false, чтобы слушатель их не трогал.
 */
final class CarResaleChannelsSeeder extends Seeder
{
    public function run(): void
    {
        $channels = [
            // Главный канал ниши.
            [
                'title' => 'Тачки от Лекс Авто',
                'username' => 'lexautospb',   // проверь: владелец @lexautospb, СПб, ~173k
                'is_active' => true,
            ],

            // Прочие крупные каналы по перепродаже/подбору авто.
            // @username — предварительные, сверь перед подключением userbot.
            [
                'title' => 'Перекупы авто — объявления',
                'username' => null,
                'is_active' => false,
            ],
            [
                'title' => 'Авто под ключ / подбор',
                'username' => null,
                'is_active' => false,
            ],
            [
                'title' => 'Битые и восстановленные авто',
                'username' => null,
                'is_active' => false,
            ],
            [
                'title' => 'Авто из Европы и Кореи',
                'username' => null,
                'is_active' => false,
            ],
            [
                'title' => 'Срочная продажа авто (торг)',
                'username' => null,
                'is_active' => false,
            ],
        ];

        foreach ($channels as $channel) {
            Channel::updateOrCreate(['title' => $channel['title']], $channel);
        }

        $this->command?->info('Каналы по перепродаже авто засеяны ('.count($channels).').');
    }
}
