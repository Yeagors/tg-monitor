<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\Plan;
use App\Services\Payments\PaymentGatewayException;
use App\Services\Payments\SubscriptionService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Страница тарифов: текущий план, переключатель месяц/год и оплата
 * картой/СБП (шлюз по умолчанию) либо через Telegram Stars.
 */
#[Layout('layouts.app')]
final class Billing extends Component
{
    /** Период оплаты: monthly | annual. */
    public string $period = 'monthly';

    /**
     * Переключает период оплаты
     */
    public function setPeriod(string $period): void
    {
        $this->period = $period === 'annual' ? 'annual' : 'monthly';
    }

    /**
     * Запускает оплату тарифа выбранным способом и ведёт на страницу оплаты
     */
    public function checkout(int $planId, string $gateway): mixed
    {
        $plan = Plan::where('is_active', true)->findOrFail($planId);

        if ($plan->isFree()) {
            $this->addError('checkout', 'Бесплатный тариф не требует оплаты.');

            return null;
        }

        try {
            $request = app(SubscriptionService::class)
                ->startCheckout(auth()->user(), $plan, $gateway, $this->period);
        } catch (PaymentGatewayException $e) {
            $this->addError('checkout', $e->getMessage());

            return null;
        }

        return $this->redirectRoute('billing.show', ['payment' => $request->id], navigate: false);
    }

    public function render(): View
    {
        $user = auth()->user();

        return view('livewire.billing', [
            'currentPlan' => $user->currentPlan(),
            'subscription' => $user->activeSubscription(),
            // Демо/Free не продаём отдельно — показываем только платные тарифы.
            'plans' => Plan::where('is_active', true)->where('price', '>', 0)->orderBy('price')->get(),
            'defaultGateway' => (string) config('payments.default', 'fake'),
            'annualDiscount' => (int) round(Plan::ANNUAL_DISCOUNT * 100),
        ]);
    }
}
