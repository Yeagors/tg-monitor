<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Статус подписки пользователя.
 */
enum SubscriptionStatus: string
{
    case Active = 'active';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Активна',
            self::Expired => 'Истекла',
            self::Cancelled => 'Отменена',
        };
    }
}
