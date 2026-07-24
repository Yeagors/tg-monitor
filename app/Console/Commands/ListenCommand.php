<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Channel;
use App\Services\Ingestion\PostIngestor;
use Carbon\Carbon;
use danog\MadelineProto\API;
use Illuminate\Console\Command;

/**
 * Userbot-слушатель на MadelineProto: логинится под аккаунтом-слушателем,
 * ловит новые посты в отслеживаемых каналах и передаёт их в PostIngestor.
 *
 * ВАЖНО: это долгоживущий демон. В проде запускается под Supervisor.
 * Пакет danog/madelineproto лучше ставить и запускать в Linux/WSL:
 *   composer require danog/madelineproto
 *
 * Требует в .env: TELEGRAM_API_ID, TELEGRAM_API_HASH, TELEGRAM_LISTENER_PHONE.
 */
final class ListenCommand extends Command
{
    protected $signature = 'tg:listen';

    protected $description = 'Слушать Telegram-каналы через userbot (MadelineProto)';

    public function handle(PostIngestor $ingestor): int
    {
        $apiClass = '\\danog\\MadelineProto\\API';
        if (! class_exists($apiClass)) {
            $this->error('Пакет danog/madelineproto не установлен.');
            $this->line('Установи его (лучше в WSL/Linux): composer require danog/madelineproto');

            return self::FAILURE;
        }

        $apiId = (int) config('services.telegram.api_id');
        $apiHash = (string) config('services.telegram.api_hash');
        $phone = (string) config('services.telegram.listener_phone');

        if ($apiId === 0 || $apiHash === '' || $phone === '') {
            $this->error('Заполни TELEGRAM_API_ID, TELEGRAM_API_HASH и TELEGRAM_LISTENER_PHONE в .env.');

            return self::FAILURE;
        }

        $sessionPath = (string) config('services.telegram.session_path');
        @mkdir(dirname($sessionPath), 0775, true);

        /** @var API $madeline */
        $madeline = new $apiClass($sessionPath);
        $madeline->start();

        $this->info('Слушатель запущен. Отслеживаю активные каналы...');

        // Карта: внутренний peer-id канала → модель Channel.
        // (Для MVP матчим по username/заголовку; в проде — по tg_id.)
        $activeChannels = Channel::where('is_active', true)->get();

        // Простой polling-цикл. Для прод-нагрузки перейти на EventHandler MadelineProto.
        while (true) {
            $updates = $madeline->getUpdates(['timeout' => 10]);

            foreach ($updates as $update) {
                $message = $update['update']['message'] ?? null;
                if (! is_array($message) || ($message['_'] ?? '') !== 'message') {
                    continue;
                }

                $peerId = $message['peer_id']['channel_id'] ?? null;
                if ($peerId === null) {
                    continue; // не пост канала
                }

                $channel = $activeChannels->firstWhere('tg_id', (int) $peerId);
                if ($channel === null) {
                    continue; // канал не отслеживается
                }

                $ingestor->ingest(
                    channel: $channel,
                    messageId: (int) ($message['id'] ?? 0),
                    text: (string) ($message['message'] ?? ''),
                    postedAt: isset($message['date']) ? Carbon::createFromTimestamp((int) $message['date']) : null,
                    raw: $message,
                );

                $this->line('Принят пост '.$message['id'].' из «'.$channel->title.'»');
            }
        }
    }
}
