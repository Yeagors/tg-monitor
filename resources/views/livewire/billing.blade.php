<div class="py-8">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">

        <div class="flex items-center justify-between flex-wrap gap-3">
            <h1 class="text-2xl font-semibold text-gray-800">Тариф и оплата</h1>

            {{-- Переключатель периода --}}
            <div class="inline-flex rounded-lg border border-gray-200 bg-white p-1 text-sm">
                <button wire:click="setPeriod('monthly')"
                        class="px-3 py-1.5 rounded-md {{ $period === 'monthly' ? 'bg-indigo-600 text-white' : 'text-gray-600 hover:text-gray-800' }}">
                    Помесячно
                </button>
                <button wire:click="setPeriod('annual')"
                        class="px-3 py-1.5 rounded-md {{ $period === 'annual' ? 'bg-indigo-600 text-white' : 'text-gray-600 hover:text-gray-800' }}">
                    На год
                    <span class="ml-1 text-xs {{ $period === 'annual' ? 'text-indigo-100' : 'text-emerald-600' }}">−{{ $annualDiscount }}%</span>
                </button>
            </div>
        </div>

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

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            @foreach ($plans as $plan)
                @php
                    $price = $plan->priceFor($period);
                    $stars = $plan->starsFor($period);
                    $isCurrent = $currentPlan && $currentPlan->id === $plan->id;
                @endphp
                <div class="bg-white shadow sm:rounded-lg p-6 flex flex-col">
                    <div class="flex items-baseline justify-between">
                        <h3 class="text-lg font-semibold text-gray-800">{{ $plan->name }}</h3>
                        <div class="text-right">
                            <span class="text-xl font-bold text-gray-900">
                                {{ number_format($price, 0, '.', ' ') }} ₽
                            </span>
                            <div class="text-xs text-gray-400">за {{ $period === 'annual' ? 'год' : 'месяц' }}</div>
                        </div>
                    </div>

                    @if ($period === 'annual')
                        <p class="text-xs text-emerald-600 mt-1">
                            ≈ {{ number_format($price / 12, 0, '.', ' ') }} ₽/мес · выгода {{ $annualDiscount }}%
                        </p>
                    @endif

                    <ul class="mt-4 space-y-1 text-sm text-gray-600 flex-1">
                        <li>• Каналов: <b>{{ $plan->channels_limit }}</b></li>
                        <li>• Фильтров: <b>{{ $plan->filters_limit }}</b></li>
                        <li>• Уведомления:
                            <b>{{ $plan->delay_minutes > 0 ? 'через '.$plan->delay_minutes.' мин' : 'мгновенно' }}</b>
                        </li>
                        @if ($stars > 0)
                            <li>• В Telegram Stars: <b>{{ $stars }} ⭐</b></li>
                        @endif
                    </ul>

                    <div class="mt-5 space-y-2">
                        @if ($isCurrent)
                            <span class="block text-center text-sm text-emerald-600 font-medium">Ваш текущий тариф</span>
                        @else
                            <button wire:click="checkout({{ $plan->id }}, '{{ $defaultGateway }}')"
                                    wire:loading.attr="disabled"
                                    class="w-full bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium py-2 rounded-md">
                                Оплатить картой / СБП
                            </button>
                            @if ($stars > 0)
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
