<div class="py-8">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">

        <h1 class="text-2xl font-semibold text-gray-800">Тариф и оплата</h1>

        <div class="bg-white shadow sm:rounded-lg p-6">
            <p class="text-sm text-gray-500">Текущий тариф</p>
            <p class="text-xl font-semibold text-gray-800">{{ $currentPlan?->name ?? 'Free' }}</p>
            @if ($subscription)
                <p class="text-sm text-gray-500 mt-1">
                    Активна до {{ $subscription->ends_at?->format('d.m.Y H:i') ?? '—' }}
                </p>
            @endif
        </div>

        @error('checkout')
            <div class="bg-rose-50 border border-rose-200 text-rose-700 text-sm rounded-lg p-3">{{ $message }}</div>
        @enderror

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            @foreach ($plans as $plan)
                <div class="bg-white shadow sm:rounded-lg p-6 flex flex-col">
                    <div class="flex items-baseline justify-between">
                        <h3 class="text-lg font-semibold text-gray-800">{{ $plan->name }}</h3>
                        <span class="text-xl font-bold text-gray-900">
                            @if ($plan->isFree())
                                Бесплатно
                            @else
                                {{ number_format((float) $plan->price, 0, '.', ' ') }} ₽
                            @endif
                        </span>
                    </div>

                    <ul class="mt-4 space-y-1 text-sm text-gray-600 flex-1">
                        <li>• Фильтров: <b>{{ $plan->filters_limit }}</b></li>
                        <li>• Задержка уведомлений:
                            <b>{{ $plan->delay_minutes > 0 ? $plan->delay_minutes.' мин' : 'мгновенно' }}</b>
                        </li>
                        <li>• Период: <b>{{ $plan->period_days }} дн.</b></li>
                        @if ($plan->stars_price > 0)
                            <li>• В Telegram Stars: <b>{{ $plan->stars_price }} ⭐</b></li>
                        @endif
                    </ul>

                    <div class="mt-5 space-y-2">
                        @if ($plan->isFree())
                            <span class="block text-center text-sm text-gray-400">Тариф по умолчанию</span>
                        @elseif ($currentPlan && $currentPlan->id === $plan->id)
                            <span class="block text-center text-sm text-emerald-600 font-medium">Ваш текущий тариф</span>
                        @else
                            <button wire:click="checkout({{ $plan->id }}, '{{ $defaultGateway }}')"
                                    wire:loading.attr="disabled"
                                    class="w-full bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium py-2 rounded-md">
                                Оплатить картой / СБП
                            </button>
                            @if ($plan->stars_price > 0)
                                <button wire:click="checkout({{ $plan->id }}, 'stars')"
                                        wire:loading.attr="disabled"
                                        class="w-full bg-yellow-400 hover:bg-yellow-500 text-gray-900 text-sm font-medium py-2 rounded-md">
                                    Оплатить Telegram Stars ⭐
                                </button>
                            @endif
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

    </div>
</div>
