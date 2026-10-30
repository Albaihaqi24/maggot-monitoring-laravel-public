<?php

namespace App\Livewire;

use App\Models\ActivityLog;
use App\Models\Batch;
use App\Models\IssueReport;
use App\Models\Task;
use App\Services\DashboardService;
use App\Services\ManagementService;
use App\Support\Clock;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class OwnerDashboard extends Component
{
    use WithPagination;

    public string $month = '';

    public ?int $selectedBatch = null;

    public string $reportFrom = '';

    public string $reportUntil = '';

    public string $batchSearch = '';

    public function mount(): void
    {
        Gate::authorize('manage');
        $now = Clock::localNow();
        $this->month = $now->format('Y-m');
        $this->reportFrom = $now->startOfMonth()->toDateString();
        $this->reportUntil = $now->toDateString();
        $this->selectedBatch = Batch::query()->orderByDesc('id')->value('id');
    }

    public function refreshCharts(DashboardService $service): void
    {
        Gate::authorize('manage');
        $this->dispatch('charts-updated', charts: $service->charts(auth()->user(), $this->month, $this->selectedBatch));
    }

    public function updatedMonth(): void
    {
        $this->refreshCharts(app(DashboardService::class));
    }

    public function updatedSelectedBatch(): void
    {
        $this->refreshCharts(app(DashboardService::class));
    }

    public function updatedBatchSearch(): void
    {
        $this->resetPage('batches');
    }

    public function resolveIssue(int $id, ManagementService $service): void
    {
        Gate::authorize('manage');
        $service->resolveIssue(auth()->user(), $id);
        session()->flash('status', 'Laporan masalah ditandai selesai.');
    }

    public function render(): View
    {
        Gate::authorize('manage');
        Validator::make(['month' => $this->month], ['month' => 'required|date_format:Y-m'])->validate();
        $service = app(DashboardService::class);

        return view('livewire.owner-dashboard', [
            'kpis' => $service->ownerKpis(auth()->user(), $this->month),
            'charts' => $service->charts(auth()->user(), $this->month, $this->selectedBatch),
            'batchOptions' => Batch::query()->orderByDesc('id')->get(['id', 'code']),
            'batches' => Batch::query()->with('creator')->whereNull('archived_at')->where('code', 'like', '%'.mb_substr($this->batchSearch, 0, 80).'%')->latest()->paginate(8, ['*'], 'batches'),
            'activities' => ActivityLog::query()->with('user')->whereNotNull('user_id')->whereNotIn('entity_type', ['sensor_devices', 'sensor_logs'])->latest('id')->limit(12)->get(),
            'lateTasks' => Task::query()->with(['assignee', 'batch'])->where('status', 'pending')->where('due_at', '<', now())->orderBy('due_at')->limit(12)->get(),
            'issues' => IssueReport::query()->with(['user', 'batch'])->where('status', 'open')->latest()->limit(12)->get(),
        ]);
    }
}
