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
 * Страница тарифов: показывает текущий план и позволяет оплатить Premium
 * картой/СБП (шлюз по умолчанию) или через Telegram Stars.
 */
#[Layout('layouts.app')]
final class Billing extends Component
{
    /**
     * Запускает оплату тарифа выбранным способом и ведёт на страницу оплаты
     */
    public function checkout(int $planId, string $gateway): mixed
    {
        $plan = Plan::where('is_active', true)->findOrFail($planId);

        if ($plan->isFree()) {
            $this->addError('checkout', 'Free-тариф не требует оплаты.');

            return null;
        }

        try {
            $request = app(SubscriptionService::class)
                ->startCheckout(auth()->user(), $plan, $gateway);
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
            'plans' => Plan::where('is_active', true)->orderBy('price')->get(),
            'defaultGateway' => (string) config('payments.default', 'fake'),
        ]);
    }
}
