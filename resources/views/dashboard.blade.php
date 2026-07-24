<x-app-layout>
    @php
        /** @var \App\Models\User $user */
        $user = auth()->user();
        $plan = $user->currentPlan();
        $filtersCount = $user->filters()->where('is_active', true)->count();
        $matchesCount = \App\Models\MatchResult::where('matched', true)
            ->whereHas('filter', fn ($q) => $q->where('user_id', $user->id))->count();
        $connected = ! empty($user->telegram_chat_id);
    @endphp

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div class="bg-amber-50 border border-amber-200 text-amber-800 text-sm rounded-lg p-3">
                    {{ session('status') }}
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white shadow sm:rounded-lg p-6">
                    <p class="text-sm text-gray-500">Тариф</p>
                    <p class="text-2xl font-semibold text-gray-800">{{ $plan?->name ?? 'Free' }}</p>
                    <a href="{{ route('billing') }}" class="text-sm text-indigo-600 hover:text-indigo-800">Управлять →</a>
                </div>
                <div class="bg-white shadow sm:rounded-lg p-6">
                    <p class="text-sm text-gray-500">Активных фильтров</p>
                    <p class="text-2xl font-semibold text-gray-800">
                        {{ $filtersCount }} <span class="text-base text-gray-400">/ {{ $plan?->filters_limit ?? 1 }}</span>
                    </p>
                    <a href="{{ route('filters') }}" class="text-sm text-indigo-600 hover:text-indigo-800">Настроить →</a>
                </div>
                <div class="bg-white shadow sm:rounded-lg p-6">
                    <p class="text-sm text-gray-500">Совпадений всего</p>
                    <p class="text-2xl font-semibold text-gray-800">{{ $matchesCount }}</p>
                    <a href="{{ route('matches') }}" class="text-sm text-indigo-600 hover:text-indigo-800">История →</a>
                </div>
            </div>

            <div class="bg-white shadow sm:rounded-lg p-6 flex items-center justify-between gap-4">
                <div>
                    <p class="font-medium text-gray-800">Уведомления в Telegram</p>
                    <p class="text-sm text-gray-500">
                        @if ($connected)
                            ✅ Бот подключён — совпадения приходят в личку.
                        @else
                            Подключите бота, чтобы получать совпадения мгновенно в Telegram.
                        @endif
                    </p>
                </div>
                @unless ($connected)
                    <a href="{{ route('telegram.connect') }}"
                       class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium py-2 px-4 rounded-md shrink-0">
                        Подключить Telegram
                    </a>
                @endunless
            </div>

        </div>
    </div>
</x-app-layout>
