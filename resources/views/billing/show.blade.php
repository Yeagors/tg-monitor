<x-app-layout>
    <div class="py-8">
        <div class="max-w-lg mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow sm:rounded-lg p-6 text-center space-y-4"
                 x-data="paymentPoller({{ $payment->id }}, '{{ $payment->status->value }}')">

                <h1 class="text-xl font-semibold text-gray-800">
                    Оплата тарифа «{{ $payment->plan?->name ?? '—' }}»
                </h1>
                <p class="text-2xl font-bold text-gray-900">
                    {{ number_format((float) $payment->amount, 2, '.', ' ') }} ₽
                </p>

                @if (session('status'))
                    <div class="bg-emerald-50 text-emerald-700 text-sm rounded p-2">{{ session('status') }}</div>
                @endif

                {{-- Блок ожидания оплаты --}}
                <div x-show="status === 'pending'" class="space-y-4">
                    @if ($qrSvg)
                        <div class="flex justify-center">
                            <div class="w-64 h-64">{!! $qrSvg !!}</div>
                        </div>
                        <p class="text-sm text-gray-500">Отсканируйте QR или перейдите по ссылке для оплаты.</p>
                    @endif

                    @if ($payment->qr_url)
                        <a href="{{ $payment->qr_url }}" target="_blank"
                           class="inline-block text-indigo-600 hover:text-indigo-800 text-sm break-all">
                            {{ $payment->qr_url }}
                        </a>
                    @endif

                    @if ($isFake)
                        <div class="pt-2">
                            <a href="{{ route('billing.fake.confirm', $payment) }}"
                               class="inline-block bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium py-2 px-4 rounded-md">
                                Имитировать оплату (демо)
                            </a>
                        </div>
                    @endif

                    <p class="text-xs text-gray-400">Статус обновляется автоматически…</p>
                </div>

                {{-- Успех --}}
                <div x-show="status === 'confirmed'" x-cloak class="space-y-3">
                    <div class="text-5xl">✅</div>
                    <p class="text-lg font-medium text-emerald-700">Оплачено! Подписка активирована.</p>
                    <a href="{{ route('billing') }}" class="inline-block text-indigo-600 hover:text-indigo-800 text-sm">
                        Вернуться к тарифам
                    </a>
                </div>

                {{-- Ошибка/отмена --}}
                <div x-show="['failed','cancelled','refunded'].includes(status)" x-cloak class="space-y-3">
                    <div class="text-5xl">❌</div>
                    <p class="text-lg font-medium text-rose-700">Платёж не завершён.</p>
                    <a href="{{ route('billing') }}" class="inline-block text-indigo-600 hover:text-indigo-800 text-sm">
                        Выбрать тариф заново
                    </a>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            function paymentPoller(paymentId, initialStatus) {
                return {
                    status: initialStatus,
                    timer: null,
                    init() {
                        if (this.status === 'pending') {
                            this.timer = setInterval(() => this.poll(), 3000);
                        }
                    },
                    async poll() {
                        try {
                            const res = await fetch(`/billing/${paymentId}/status`, {
                                headers: { 'Accept': 'application/json' },
                            });
                            const data = await res.json();
                            this.status = data.status;
                            if (this.status !== 'pending') {
                                clearInterval(this.timer);
                            }
                        } catch (e) {
                            // молча ждём следующего тика
                        }
                    },
                };
            }
        </script>
    @endpush
</x-app-layout>
