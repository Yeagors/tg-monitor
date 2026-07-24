<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Enums\Niche;
use App\Models\Channel;
use App\Models\Filter;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;

/**
 * Управление фильтрами пользователя: список, создание/редактирование,
 * привязка каналов, включение/выключение. Учитывает лимит тарифа.
 */
#[Layout('layouts.app')]
final class Filters extends Component
{
    public ?int $editingId = null;

    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('required|string')]
    public string $niche = 'sale';

    #[Validate('required|string|max:2000')]
    public string $criteria = '';

    #[Validate('nullable|string|max:500')]
    public string $keywords = '';

    /** @var array<int, int> */
    #[Validate('array')]
    public array $selectedChannels = [];

    public bool $isActive = true;

    /**
     * Открывает форму редактирования существующего фильтра
     */
    public function edit(int $id): void
    {
        $filter = $this->userFilters()->findOrFail($id);

        $this->editingId = $filter->id;
        $this->name = $filter->name;
        $this->niche = $filter->niche->value;
        $this->criteria = $filter->criteria;
        $this->keywords = implode(', ', $filter->keywords ?? []);
        $this->isActive = $filter->is_active;
        $this->selectedChannels = $filter->channels()->pluck('channels.id')->all();
    }

    /**
     * Сохраняет фильтр (создаёт новый или обновляет текущий)
     */
    public function save(): void
    {
        $this->validate();

        // Лимит тарифа проверяем только при создании нового активного фильтра.
        if ($this->editingId === null && $this->isActive && ! auth()->user()->canCreateFilter()) {
            $this->addError('name', 'Достигнут лимит активных фильтров на вашем тарифе. Оформите Premium.');

            return;
        }

        $data = [
            'name' => $this->name,
            'niche' => $this->niche,
            'criteria' => $this->criteria,
            'keywords' => $this->parseKeywords(),
            'is_active' => $this->isActive,
        ];

        if ($this->editingId !== null) {
            $filter = $this->userFilters()->findOrFail($this->editingId);
            $filter->update($data);
        } else {
            $filter = auth()->user()->filters()->create($data);
        }

        $filter->channels()->sync($this->selectedChannels);

        $this->resetForm();
        $this->dispatch('saved');
    }

    /**
     * Удаляет фильтр пользователя
     */
    public function delete(int $id): void
    {
        $this->userFilters()->findOrFail($id)->delete();

        if ($this->editingId === $id) {
            $this->resetForm();
        }
    }

    /**
     * Переключает активность фильтра
     */
    public function toggle(int $id): void
    {
        $filter = $this->userFilters()->findOrFail($id);

        if (! $filter->is_active && ! auth()->user()->canCreateFilter()) {
            $this->addError('name', 'Лимит активных фильтров исчерпан — включить нельзя.');

            return;
        }

        $filter->update(['is_active' => ! $filter->is_active]);
    }

    /**
     * Сбрасывает форму в исходное состояние
     */
    public function resetForm(): void
    {
        $this->reset(['editingId', 'name', 'niche', 'criteria', 'keywords', 'selectedChannels', 'isActive']);
        $this->niche = 'sale';
        $this->isActive = true;
        $this->resetErrorBag();
    }

    public function render(): View
    {
        return view('livewire.filters', [
            'filters' => $this->userFilters()->with('channels')->latest()->get(),
            'channels' => Channel::where('is_active', true)->orderBy('title')->get(),
            'niches' => Niche::options(),
            'plan' => auth()->user()->currentPlan(),
        ]);
    }

    /**
     * Разбирает строку ключевых слов в массив
     *
     * @return array<int, string>
     */
    private function parseKeywords(): array
    {
        return collect(explode(',', $this->keywords))
            ->map(fn (string $k): string => trim($k))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Билдер фильтров текущего пользователя
     *
     * @return HasMany<Filter, User>
     */
    private function userFilters(): HasMany
    {
        return auth()->user()->filters();
    }
}
