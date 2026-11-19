<?php

namespace App\Livewire;

use App\Livewire\Forms\OperationForm;
use App\Models\Batch;
use App\Models\Task;
use App\Models\WasteIntakeLog;
use App\Services\OperationsService;
use App\Support\LocksAuthenticatedIdentity;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class Operations extends Component
{
    use LocksAuthenticatedIdentity;

    public OperationForm $form;

    #[Locked]
    public string $requestId;

    public function mount(): void
    {
        Gate::authorize('operate');
        $this->bindAuthenticatedIdentity();
        request()->validate(['task' => 'nullable|integer|min:1', 'batch' => 'nullable|integer|min:1']);
        $kind = request()->query('kind', 'waste');
        $this->selectKind(is_string($kind) && in_array($kind, ['waste', 'feeding', 'biomass', 'harvest', 'issue'], true) ? $kind : 'waste');
        if (request()->filled('batch') && $this->form->kind !== 'waste') {
            $batch = Batch::query()->whereIn('status', ['active', 'ready'])->whereNull('archived_at')->findOrFail(request()->query('batch'));
            $this->form->batch_id = (string) $batch->id;
        }
        if (request()->filled('task')) {
            $task = Task::query()->where('status', 'pending')->where('kind', $this->form->kind)
                ->where('assigned_to', auth()->id())->findOrFail(request()->query('task'));
            $this->form->batch_id = (string) $task->batch_id;
            $this->form->task_id = (string) $task->id;
        }
    }

    public function selectKind(string $kind): void
    {
        $this->authorizeAuthenticatedIdentity();
        Gate::authorize('operate');
        abort_unless(in_array($kind, ['waste', 'feeding', 'biomass', 'harvest', 'issue'], true), 422);
        $this->form->freshFor($kind);
        $this->requestId = (string) Str::uuid();
        $this->resetValidation();
    }

    public function updatedFormBatchId(): void
    {
        $this->authorizeAuthenticatedIdentity();
        Gate::authorize('operate');
        $this->form->task_id = '';
    }

    public function save(OperationsService $service): void
    {
        $this->authorizeAuthenticatedIdentity();
        Gate::authorize('operate');
        $kind = $this->form->kind;
        $service->record(auth()->user(), $kind, $this->form->normalized(), $this->requestId);
        $this->selectKind($kind);
        session()->flash('status', 'Catatan berhasil disimpan.');
    }

    public function render(): View
    {
        $this->authorizeAuthenticatedIdentity();
        Gate::authorize('operate');

        return view('livewire.operations', [
            'batches' => Batch::query()->whereIn('status', ['active', 'ready'])->whereNull('archived_at')->orderBy('code')->get(),
            'stock' => WasteIntakeLog::query()->withSum('feedingLogs', 'weight_kg')->orderByDesc('occurred_at')->get()->filter(fn (WasteIntakeLog $log): bool => bccomp($log->weight_kg, (string) ($log->feeding_logs_sum_weight_kg ?? 0), 3) > 0),
            'tasks' => Task::query()->where('status', 'pending')->where('kind', $this->form->kind)->where('batch_id', $this->form->batch_id ?: null)
                ->where('assigned_to', auth()->id())->orderBy('due_at')->get(),
        ]);
    }
}
