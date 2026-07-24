<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Статус запроса на оплату подписки.
 */
enum PaymentStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Ожидает оплаты',
            self::Confirmed => 'Оплачено',
            self::Failed => 'Ошибка',
            self::Cancelled => 'Отменён',
            self::Refunded => 'Возврат',
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Confirmed, self::Failed, self::Cancelled, self::Refunded], true);
    }

    /**
     * CSS-класс бейджа под статус (Tailwind)
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-100 text-amber-800',
            self::Confirmed => 'bg-emerald-100 text-emerald-800',
            self::Failed, self::Cancelled, self::Refunded => 'bg-rose-100 text-rose-800',
        };
    }
}
