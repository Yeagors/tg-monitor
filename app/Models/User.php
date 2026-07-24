<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\SubscriptionStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'telegram_chat_id', 'telegram_username'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Фильтры пользователя
     *
     * @return HasMany<Filter, $this>
     */
    public function filters(): HasMany
    {
        return $this->hasMany(Filter::class);
    }

    /**
     * Подписки пользователя
     *
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * Возвращает активную подписку пользователя (или null на бесплатном тарифе)
     */
    public function activeSubscription(): ?Subscription
    {
        return $this->subscriptions()
            ->where('status', SubscriptionStatus::Active->value)
            ->where(function ($q): void {
                $q->whereNull('ends_at')->orWhere('ends_at', '>', now());
            })
            ->with('plan')
            ->latest('starts_at')
            ->first();
    }

    /**
     * Возвращает текущий тариф: активный из подписки или бесплатный по умолчанию
     */
    public function currentPlan(): ?Plan
    {
        return $this->activeSubscription()?->plan
            ?? Plan::where('slug', 'free')->first();
    }

    /**
     * Может ли пользователь создать ещё один активный фильтр (лимит тарифа)
     */
    public function canCreateFilter(): bool
    {
        $limit = $this->currentPlan()?->filters_limit ?? 1;
        $used = $this->filters()->where('is_active', true)->count();

        return $used < $limit;
    }
}
