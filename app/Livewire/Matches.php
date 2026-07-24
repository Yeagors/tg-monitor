<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\MatchResult;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * История совпадений: объявления, которые подошли под фильтры пользователя.
 */
#[Layout('layouts.app')]
final class Matches extends Component
{
    use WithPagination;

    public function render(): View
    {
        $userId = auth()->id();

        $matches = MatchResult::query()
            ->where('matched', true)
            ->whereHas('filter', fn ($q) => $q->where('user_id', $userId))
            ->with(['post.channel', 'filter'])
            ->latest()
            ->paginate(15);

        return view('livewire.matches', ['matches' => $matches]);
    }
}
