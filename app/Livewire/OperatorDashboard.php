<?php

namespace App\Livewire;

use App\Models\Batch;
use App\Models\BiomassLog;
use App\Models\FeedingLog;
use App\Models\HarvestLog;
use App\Models\IssueReport;
use App\Models\Task;
use App\Models\WasteIntakeLog;
use App\Services\OperationsService;
use App\Support\Clock;
use App\Support\LocksAuthenticatedIdentity;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class OperatorDashboard extends Component
{
    use LocksAuthenticatedIdentity;
    use WithPagination;

    public string $historyKind = 'feeding';

    public function mount(): void
    {
        Gate::authorize('operator');
        $this->bindAuthenticatedIdentity();
    }

    public function completeTask(int $id, OperationsService $service): void
    {
        $this->authorizeAuthenticatedIdentity();
        Gate::authorize('operator');
        $service->completeTask(auth()->user(), $id);
        session()->flash('status', 'Tugas selesai dicatat.');
    }

    public function updatedHistoryKind(): void
    {
        $this->resetPage('history');
    }

    public function render(): View
    {
        $this->authorizeAuthenticatedIdentity();
        Gate::authorize('operator');
        $model = match ($this->historyKind) {
            'waste' => WasteIntakeLog::class,'harvest' => HarvestLog::class,'biomass' => BiomassLog::class,'issue' => IssueReport::class,default => FeedingLog::class
        };
        $from = Clock::localNow()->startOfDay()->utc();
        $until = $from->addDay();

        return view('livewire.operator-dashboard', [
            'tasks' => Task::query()->with('batch')->where('assigned_to', auth()->id())->where('status', 'pending')->orderBy('due_at')->paginate(10, ['*'], 'tasks'),
            'todayCount' => Task::query()->where('assigned_to', auth()->id())->where('status', 'pending')->where('due_at', '>=', $from)->where('due_at', '<', $until)->count(),
            'lateCount' => Task::query()->where('assigned_to', auth()->id())->where('status', 'pending')->where('due_at', '<', now())->count(),
            'readyBatches' => Batch::query()->where('status', 'ready')->whereNull('archived_at')->orderBy('estimated_harvest_on')->paginate(6, ['*'], 'readyBatches'),
            'history' => $model::query()->where('user_id', auth()->id())->latest('occurred_at')->paginate(10, ['*'], 'history'),
        ]);
    }
}
