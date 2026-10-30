<?php

namespace App\Livewire;

use App\Models\Batch;
use App\Services\ManagementService;
use App\Support\Clock;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Batches extends Component
{
    use WithPagination;

    #[Locked]
    public ?int $editingId = null;

    public string $code = '';

    public string $rack = '';

    public string $egg_weight_grams = '0';

    public string $started_on = '';

    public string $estimated_harvest_on = '';

    public string $search = '';

    public string $filter = '';

    public bool $includeArchived = false;

    public function mount(): void
    {
        Gate::authorize('manage');
        $this->started_on = Clock::localNow()->toDateString();
        $this->estimated_harvest_on = $this->started_on;
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function updatedIncludeArchived(): void
    {
        $this->resetPage();
    }

    public function save(ManagementService $service): void
    {
        Gate::authorize('manage');
        $this->egg_weight_grams = str_replace(',', '.', $this->egg_weight_grams);
        $service->saveBatch(auth()->user(), $this->only(['code', 'rack', 'egg_weight_grams', 'started_on', 'estimated_harvest_on']), $this->editingId);
        $this->cancelEdit();
        session()->flash('status', 'Batch disimpan.');
    }

    public function edit(int $id): void
    {
        Gate::authorize('manage');
        $batch = Batch::query()->findOrFail($id);
        Gate::authorize('update', $batch);
        $this->editingId = $id;
        $this->code = $batch->code;
        $this->rack = $batch->rack;
        $this->egg_weight_grams = $batch->egg_weight_grams;
        $this->started_on = $batch->started_on->toDateString();
        $this->estimated_harvest_on = $batch->estimated_harvest_on->toDateString();
    }

    public function cancelEdit(): void
    {
        Gate::authorize('manage');
        $this->reset('editingId', 'code', 'rack', 'egg_weight_grams');
        $this->resetValidation();
    }

    public function ready(int $id, bool $ready, ManagementService $service): void
    {
        Gate::authorize('manage');
        $service->setBatchReady(auth()->user(), $id, $ready);
    }

    public function archive(int $id, ManagementService $service): void
    {
        Gate::authorize('manage');
        $service->archiveBatch(auth()->user(), $id);
        session()->flash('status', 'Batch diarsipkan; riwayat tetap tersimpan.');
    }

    public function render(): View
    {
        Gate::authorize('manage');

        return view('livewire.batches', ['batches' => Batch::query()->when(! $this->includeArchived, fn ($q) => $q->whereNull('archived_at'))->when($this->filter, fn ($q) => $q->where('status', $this->filter))->where('code', 'like', '%'.mb_substr($this->search, 0, 80).'%')->latest()->paginate(10)]);
    }
}
