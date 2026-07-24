<div class="py-8">
    <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

        <div class="flex items-center justify-between">
            <h1 class="text-2xl font-semibold text-gray-800">Мои фильтры</h1>
            <span class="text-sm text-gray-500">
                Тариф: <b>{{ $plan?->name ?? 'Free' }}</b>,
                лимит фильтров: {{ $plan?->filters_limit ?? 1 }}
            </span>
        </div>

        {{-- Форма создания/редактирования --}}
        <div class="bg-white shadow sm:rounded-lg p-6">
            <h2 class="text-lg font-medium text-gray-800 mb-4">
                {{ $editingId ? 'Редактирование фильтра' : 'Новый фильтр' }}
            </h2>

            <form wire:submit="save" class="space-y-4">
                <div>
                    <x-input-label for="name" value="Название" />
                    <x-text-input id="name" wire:model="name" class="mt-1 block w-full"
                                  placeholder="Camry до 2 млн, Москва" />
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="niche" value="Ниша" />
                    <select id="niche" wire:model="niche"
                            class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                        @foreach ($niches as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <x-input-label for="criteria" value="Критерии (обычным языком — их читает Claude)" />
                    <textarea id="criteria" wire:model="criteria" rows="3"
                              class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                              placeholder="Toyota Camry не старше 2017, до 2 млн, Москва, без ДТП, не перекуп"></textarea>
                    <x-input-error :messages="$errors->get('criteria')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="keywords" value="Ключевые слова для пре-фильтра (через запятую, необязательно)" />
                    <x-text-input id="keywords" wire:model="keywords" class="mt-1 block w-full"
                                  placeholder="camry, камри, тойота" />
                    <p class="text-xs text-gray-400 mt-1">
                        Дешёвый отсев до вызова Claude: пост уходит в модель, только если содержит хотя бы одно слово.
                    </p>
                </div>

                <div>
                    <x-input-label value="Каналы" />
                    @if ($channels->isEmpty())
                        <p class="text-sm text-gray-400 mt-1">Пока нет каналов. Добавьте их через сидер или админку.</p>
                    @else
                        <div class="mt-2 grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach ($channels as $channel)
                                <label class="flex items-center gap-2 text-sm text-gray-700">
                                    <input type="checkbox" wire:model="selectedChannels" value="{{ $channel->id }}"
                                           class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                    {{ $channel->title }}
                                    @if ($channel->username)
                                        <span class="text-gray-400">@ {{ $channel->username }}</span>
                                    @endif
                                </label>
                            @endforeach
                        </div>
                    @endif
                </div>

                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <input type="checkbox" wire:model="isActive"
                           class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                    Активен
                </label>

                <div class="flex items-center gap-3">
                    <x-primary-button>{{ $editingId ? 'Сохранить' : 'Создать' }}</x-primary-button>
                    @if ($editingId)
                        <button type="button" wire:click="resetForm" class="text-sm text-gray-500 hover:text-gray-700">
                            Отмена
                        </button>
                    @endif
                    <span wire:loading class="text-sm text-gray-400">Сохраняю…</span>
                </div>
            </form>
        </div>

        {{-- Список фильтров --}}
        <div class="bg-white shadow sm:rounded-lg divide-y">
            @forelse ($filters as $filter)
                <div class="p-4 flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="font-medium text-gray-800">{{ $filter->name }}</span>
                            <span class="text-xs px-2 py-0.5 rounded-full {{ $filter->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-500' }}">
                                {{ $filter->is_active ? 'активен' : 'выключен' }}
                            </span>
                            <span class="text-xs text-gray-400">{{ $filter->niche->label() }}</span>
                        </div>
                        <p class="text-sm text-gray-600 mt-1">{{ $filter->criteria }}</p>
                        <p class="text-xs text-gray-400 mt-1">
                            Каналы: {{ $filter->channels->pluck('title')->join(', ') ?: '—' }}
                        </p>
                    </div>
                    <div class="flex items-center gap-3 shrink-0">
                        <button wire:click="toggle({{ $filter->id }})" class="text-sm text-gray-500 hover:text-gray-700">
                            {{ $filter->is_active ? 'Выключить' : 'Включить' }}
                        </button>
                        <button wire:click="edit({{ $filter->id }})" class="text-sm text-indigo-600 hover:text-indigo-800">
                            Изменить
                        </button>
                        <button wire:click="delete({{ $filter->id }})"
                                wire:confirm="Удалить фильтр «{{ $filter->name }}»?"
                                class="text-sm text-rose-600 hover:text-rose-800">
                            Удалить
                        </button>
                    </div>
                </div>
            @empty
                <div class="p-6 text-center text-gray-400">Фильтров пока нет. Создайте первый выше.</div>
            @endforelse
        </div>

    </div>
</div>
