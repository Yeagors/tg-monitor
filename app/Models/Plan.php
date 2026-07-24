<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Тариф подписки (Free / Старт / Опыт / Прайм эра).
 */
class Plan extends Model
{
    /** Скидка на годовую оплату (2 месяца в подарок). */
    public const float ANNUAL_DISCOUNT = 0.20;

    /** Множитель месяцев в году с учётом скидки (12 × 0.8 = 9.6). */
    private const float ANNUAL_MONTHS = 12 * (1 - self::ANNUAL_DISCOUNT);

    protected $fillable = [
        'slug',
        'name',
        'price',
        'stars_price',
        'period_days',
        'filters_limit',
        'channels_limit',
        'delay_minutes',
        'monthly_realtime_quota',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'stars_price' => 'integer',
            'period_days' => 'integer',
            'filters_limit' => 'integer',
            'channels_limit' => 'integer',
            'delay_minutes' => 'integer',
            'monthly_realtime_quota' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * Бесплатный ли тариф (цена 0)
     */
    public function isFree(): bool
    {
        return (float) $this->price <= 0.0 && (int) $this->stars_price <= 0;
    }

    /**
     * Возвращает цену в рублях за период (monthly | annual)
     */
    public function priceFor(string $period): float
    {
        $monthly = (float) $this->price;

        return $period === 'annual'
            ? round($monthly * self::ANNUAL_MONTHS, 2)
            : $monthly;
    }

    /**
     * Возвращает цену в Telegram Stars за период (monthly | annual)
     */
    public function starsFor(string $period): int
    {
        $monthly = (int) $this->stars_price;

        return $period === 'annual'
            ? (int) round($monthly * self::ANNUAL_MONTHS)
            : $monthly;
    }

    /**
     * Возвращает срок действия подписки в днях за период
     */
    public function daysFor(string $period): int
    {
        return $period === 'annual' ? 365 : (int) $this->period_days;
    }
}
