<?php

namespace App\Livewire;

use App\Models\User;
use App\Services\ManagementService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Operators extends Component
{
    use WithPagination;

    public string $search = '';

    public string $filter = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function setStatus(int $id, bool $active, ManagementService $service): void
    {
        Gate::authorize('viewAny', User::class);
        $service->setOperatorStatus(auth()->user(), $id, $active);
        session()->flash('status', $active ? 'Operator diaktifkan.' : 'Operator dinonaktifkan dan sesi dicabut.');
    }

    public function render(): View
    {
        Gate::authorize('viewAny', User::class);
        $search = mb_substr($this->search, 0, 80);

        return view('livewire.operators', ['operators' => User::query()->where('role', 'operator')->where(fn ($q) => $q->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%'))->when($this->filter, fn ($q) => $q->where('status', $this->filter))->latest()->paginate(10)]);
    }
}
