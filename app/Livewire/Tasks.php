<?php

namespace App\Livewire;

use App\Models\Batch;
use App\Models\Task;
use App\Models\User;
use App\Services\ManagementService;
use App\Support\Clock;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Tasks extends Component
{
    use WithPagination;

    public string $title = '';

    public string $kind = 'feeding';

    public string $batch_id = '';

    public string $assigned_to = '';

    public string $due_at = '';

    public string $search = '';

    public string $filter = 'pending';

    public function mount(): void
    {
        Gate::authorize('manage');
        $this->due_at = Clock::inputNow();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedKind(): void
    {
        Gate::authorize('manage');
        $this->resetValidation('batch_id');
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function save(ManagementService $service): void
    {
        Gate::authorize('manage');
        $service->createTask(auth()->user(), $this->only(['title', 'kind', 'batch_id', 'assigned_to', 'due_at']));
        $this->reset('title', 'batch_id', 'assigned_to');
        session()->flash('status', 'Tugas dijadwalkan.');
    }

    public function cancel(int $id, ManagementService $service): void
    {
        Gate::authorize('manage');
        $service->cancelTask(auth()->user(), $id);
        session()->flash('status', 'Tugas dibatalkan.');
    }

    public function render(): View
    {
        Gate::authorize('manage');

        return view('livewire.tasks', ['tasks' => Task::query()->with(['batch', 'assignee'])->where('title', 'like', '%'.mb_substr($this->search, 0, 80).'%')->when($this->filter, fn ($q) => $q->where('status', $this->filter))->orderBy('due_at')->paginate(10), 'batches' => Batch::query()->whereIn('status', ['active', 'ready'])->whereNull('archived_at')->get(), 'staff' => User::query()->where('status', 'active')->where('role', 'operator')->orderBy('name')->get()]);
    }
}
