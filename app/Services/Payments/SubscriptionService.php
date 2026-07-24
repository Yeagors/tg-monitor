<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Models\PaymentRequest;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Жизненный цикл оплаты тарифа: создание платежа → подтверждение → активация
 * подписки. Логика БД/подписок живёт здесь, отдельно от шлюзов.
 */
final class SubscriptionService
{
    public function __construct(private readonly PaymentGatewayManager $gateways) {}

    /**
     * Создаёт запрос на оплату тарифа выбранным шлюзом и инициализирует его
     *
     * @param  string  $period  monthly | annual
     */
    public function startCheckout(User $user, Plan $plan, ?string $gatewayName = null, string $period = 'monthly'): PaymentRequest
    {
        $period = $period === 'annual' ? 'annual' : 'monthly';

        $gateway = $gatewayName !== null
            ? $this->gateways->make($gatewayName)
            : $this->gateways->default();

        $periodLabel = $period === 'annual' ? 'год' : 'месяц';

        $request = PaymentRequest::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'period' => $period,
            'amount' => $plan->priceFor($period),
            'status' => PaymentStatus::Pending,
            'gateway' => $gateway->name(),
            'comment' => "Тариф «{$plan->name}» ({$periodLabel})",
        ]);

        $gateway->init($request);

        return $request->refresh();
    }

    /**
     * Подтверждает платёж и активирует подписку. Идемпотентно.
     */
    public function confirm(PaymentRequest $request): PaymentRequest
    {
        if ($request->status !== PaymentStatus::Pending) {
            return $request;
        }

        DB::transaction(function () use ($request): void {
            $plan = $request->plan()->firstOrFail();

            // Завершаем прошлые активные подписки пользователя.
            Subscription::where('user_id', $request->user_id)
                ->where('status', SubscriptionStatus::Active->value)
                ->update(['status' => SubscriptionStatus::Expired->value]);

            Subscription::create([
                'user_id' => $request->user_id,
                'plan_id' => $plan->id,
                'payment_request_id' => $request->id,
                'status' => SubscriptionStatus::Active,
                'starts_at' => now(),
                'ends_at' => now()->addDays($plan->daysFor($request->period ?? 'monthly')),
            ]);

            $request->status = PaymentStatus::Confirmed;
            $request->confirmed_at = now();
            $request->save();
        });

        return $request->refresh();
    }

    /**
     * Помечает платёж как неуспешный. Идемпотентно.
     */
    public function fail(PaymentRequest $request, string $reason = ''): PaymentRequest
    {
        if ($request->status !== PaymentStatus::Pending) {
            return $request;
        }

        $request->status = PaymentStatus::Failed;
        $request->failed_reason = $reason !== '' ? $reason : 'не указано';
        $request->save();

        return $request;
    }
}
