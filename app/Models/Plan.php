<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Тариф подписки (Free / Premium / ...).
 */
class Plan extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'price',
        'stars_price',
        'period_days',
        'filters_limit',
        'delay_minutes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'stars_price' => 'integer',
            'period_days' => 'integer',
            'filters_limit' => 'integer',
            'delay_minutes' => 'integer',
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
}
