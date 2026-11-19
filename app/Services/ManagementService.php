<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\IssueReport;
use App\Models\Setting;
use App\Models\Task;
use App\Models\User;
use App\Support\Clock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ManagementService
{
    public function __construct(private AuditService $audit) {}

    public function saveBatch(User $actor, array $input, ?int $id = null): Batch
    {
        Gate::forUser($actor)->authorize('manage');
        $data = Validator::make($input, [
            'code' => ['required', 'string', 'alpha_dash', 'max:40', Rule::unique('batches', 'code')->ignore($id)],
            'rack' => 'required|string|max:80', 'egg_weight_grams' => 'required|numeric|decimal:0,3|min:0|max:1000000',
            'started_on' => 'required|date_format:Y-m-d|before_or_equal:'.Clock::localNow()->toDateString(),
            'estimated_harvest_on' => 'required|date_format:Y-m-d|after_or_equal:started_on',
        ])->validate();

        return DB::transaction(function () use ($actor, $data, $id): Batch {
            Gate::forUser($actor)->authorize('manage');
            Setting::query()->lockForUpdate()->findOrFail(1);
            if ($id) {
                $batch = Batch::query()->lockForUpdate()->findOrFail($id);
                Gate::forUser($actor)->authorize('update', $batch);
                if (! in_array($batch->status, ['active', 'ready'], true)) {
                    throw ValidationException::withMessages(['batch' => 'Batch selesai tidak dapat diedit.']);
                }
                if ($batch->feedingLogs()->exists() || $batch->biomassLogs()->exists() || $batch->harvestLogs()->exists()) {
                    if ($batch->started_on->toDateString() !== $data['started_on'] || bccomp($batch->egg_weight_grams, (string) $data['egg_weight_grams'], 3) !== 0) {
                        throw ValidationException::withMessages(['started_on' => 'Tanggal mulai/berat telur tidak dapat diubah setelah ada log.']);
                    }
                }
                $batch->update($data);
            } else {
                $batch = Batch::query()->create([...$data, 'created_by' => $actor->id, 'status' => 'active']);
            }
            $this->audit->record($actor, $id ? 'batch.updated' : 'batch.created', $batch);

            return $batch;
        }, 3);
    }

    public function setBatchReady(User $actor, int $id, bool $ready): void
    {
        Gate::forUser($actor)->authorize('manage');
        DB::transaction(function () use ($actor, $id, $ready): void {
            Setting::query()->lockForUpdate()->findOrFail(1);
            $batch = Batch::query()->lockForUpdate()->findOrFail($id);
            Gate::forUser($actor)->authorize('update', $batch);
            if (! in_array($batch->status, ['active', 'ready'], true)) {
                throw ValidationException::withMessages(['batch' => 'Status batch tidak dapat diubah.']);
            }
            $batch->update(['status' => $ready ? 'ready' : 'active']);
            $this->audit->record($actor, 'batch.status_changed', $batch);
        }, 3);
    }

    public function archiveBatch(User $actor, int $id): void
    {
        Gate::forUser($actor)->authorize('manage');
        DB::transaction(function () use ($actor, $id): void {
            Setting::query()->lockForUpdate()->findOrFail(1);
            $batch = Batch::query()->lockForUpdate()->findOrFail($id);
            Gate::forUser($actor)->authorize('update', $batch);
            $batch->update(['archived_at' => now(), 'status' => $batch->status === 'completed' ? 'completed' : 'cancelled']);
            foreach ($batch->tasks()->where('status', 'pending')->lockForUpdate()->get() as $task) {
                $task->update(['status' => 'cancelled', 'cancellation_reason' => 'Batch diarsipkan.']);
                $this->audit->record($actor, 'task.cancelled', $task);
            }
            $this->audit->record($actor, 'batch.archived', $batch);
        }, 3);
    }

    public function setOperatorStatus(User $actor, int $id, bool $active): void
    {
        Gate::forUser($actor)->authorize('manage');
        DB::transaction(function () use ($actor, $id, $active): void {
            $target = User::query()->lockForUpdate()->findOrFail($id);
            Gate::forUser($actor)->authorize('update', $target);
            $target->forceFill(['status' => $active ? 'active' : 'inactive'])->save();
            if (! $active) {
                DB::table('sessions')->where('user_id', $target->id)->delete();
            }
            $this->audit->record($actor, $active ? 'operator.approved' : 'operator.deactivated', $target);
        }, 3);
    }

    public function createTask(User $actor, array $input): Task
    {
        Gate::forUser($actor)->authorize('manage');
        $data = Validator::make($input, [
            'title' => 'required|string|max:160', 'kind' => ['required', Rule::in(['feeding', 'harvest', 'cleaning', 'general'])],
            'batch_id' => 'nullable|integer|exists:batches,id', 'assigned_to' => 'required|integer|exists:users,id',
            'due_at' => 'required|date_format:Y-m-d\TH:i',
        ])->validate();
        $data['batch_id'] = ! empty($data['batch_id']) ? (int) $data['batch_id'] : null;
        if (in_array($data['kind'], ['feeding', 'harvest'], true) && ! $data['batch_id']) {
            throw ValidationException::withMessages(['batch_id' => 'Pilih batch untuk tugas pakan/panen.']);
        }

        return DB::transaction(function () use ($actor, $data): Task {
            Setting::query()->lockForUpdate()->findOrFail(1);
            $assignee = User::query()->lockForUpdate()->find($data['assigned_to']);
            if (! $assignee?->isOperator()) {
                throw ValidationException::withMessages(['assigned_to' => 'Pilih Operator aktif. Owner tidak dapat ditugaskan sebagai pelaksana.']);
            }
            if ($data['batch_id'] && ! Batch::query()->whereKey($data['batch_id'])->whereIn('status', ['active', 'ready'])->whereNull('archived_at')->exists()) {
                throw ValidationException::withMessages(['batch_id' => 'Batch tidak aktif.']);
            }
            $task = Task::query()->create([...$data, 'due_at' => Clock::utc($data['due_at']), 'created_by' => $actor->id]);
            $this->audit->record($actor, 'task.created', $task);

            return $task;
        }, 3);
    }

    public function cancelTask(User $actor, int $id): void
    {
        Gate::forUser($actor)->authorize('manage');
        DB::transaction(function () use ($actor, $id): void {
            Setting::query()->lockForUpdate()->findOrFail(1);
            $task = Task::query()->lockForUpdate()->findOrFail($id);
            if ($task->status !== 'pending') {
                throw ValidationException::withMessages(['task' => 'Hanya tugas pending yang dapat dibatalkan.']);
            }
            $task->update(['status' => 'cancelled', 'cancellation_reason' => 'Dibatalkan Owner.']);
            $this->audit->record($actor, 'task.cancelled', $task);
        }, 3);
    }

    public function resolveIssue(User $actor, int $id): void
    {
        Gate::forUser($actor)->authorize('manage');
        DB::transaction(function () use ($actor, $id): void {
            $issue = IssueReport::query()->lockForUpdate()->findOrFail($id);
            $issue->update(['status' => 'resolved']);
            $this->audit->record($actor, 'issue.resolved', $issue);
        }, 3);
    }

    public function saveSettings(User $actor, array $input): void
    {
        Gate::forUser($actor)->authorize('manage');
        $data = Validator::make($input, [
            'maggot_price' => 'required|numeric|decimal:0,2|min:0|max:1000000000',
            'kasgot_price' => 'required|numeric|decimal:0,2|min:0|max:1000000000',
        ])->validate();
        DB::transaction(function () use ($actor, $data): void {
            $settings = Setting::query()->lockForUpdate()->findOrFail(1);
            $settings->update($data);
            $this->audit->record($actor, 'settings.updated', $settings);
        }, 3);
    }
}
