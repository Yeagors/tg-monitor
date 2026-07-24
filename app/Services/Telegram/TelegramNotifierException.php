<?php

declare(strict_types=1);

namespace App\Services\Telegram;

use RuntimeException;

/**
 * Ошибка отправки уведомления через Telegram Bot API.
 */
final class TelegramNotifierException extends RuntimeException {}
