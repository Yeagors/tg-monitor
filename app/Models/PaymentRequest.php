<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Запрос на оплату тарифа. Один провайдер (fake/tbank/stars) на запрос.
 */
class PaymentRequest extends Model
{
    protected $fillable = [
        'user_id',
        'plan_id',
        'period',
        'amount',
        'status',
        'gateway',
        'external_id',
        'qr_payload',
        'qr_url',
        'gateway_payload',
        'comment',
        'failed_reason',
        'confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'status' => PaymentStatus::class,
            'gateway_payload' => 'array',
            'confirmed_at' => 'datetime',
        ];
    }

    /**
     * Сумма к списанию. Отдельный аксессор — чтобы шлюзы не лезли в поля напрямую.
     */
    public function getPayableAmountAttribute(): float
    {
        return (float) $this->amount;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function isPending(): bool
    {
        return $this->status === PaymentStatus::Pending;
    }

    public function isConfirmed(): bool
    {
        return $this->status === PaymentStatus::Confirmed;
    }

    public function isFake(): bool
    {
        return $this->gateway === 'fake';
    }
}
