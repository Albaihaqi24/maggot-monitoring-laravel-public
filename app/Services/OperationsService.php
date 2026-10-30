<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\BiomassLog;
use App\Models\FeedingLog;
use App\Models\HarvestLog;
use App\Models\IssueReport;
use App\Models\OperationReceipt;
use App\Models\Setting;
use App\Models\Task;
use App\Models\User;
use App\Models\WasteIntakeLog;
use App\Support\Clock;
use App\Support\Decimal;
use App\Support\OperationRules;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** Satu pintu transaksi log, stok, batch, tugas, idempotensi, dan audit. */
class OperationsService
{
    public function __construct(private AuditService $audit) {}

    public function record(User $actor, string $kind, array $input, string $requestId): Model
    {
        Gate::forUser($actor)->authorize('operate');
        Validator::make(['request_id' => $requestId], ['request_id' => 'required|uuid'])->validate();
        $data = Validator::make($input, OperationRules::for($kind))->validate();
        foreach (['batch_id', 'task_id', 'waste_intake_log_id'] as $key) {
            if (array_key_exists($key, $data)) {
                $data[$key] = $data[$key] !== null && $data[$key] !== '' ? (int) $data[$key] : null;
            }
        }
        foreach (['weight_kg', 'maggot_kg', 'kasgot_kg'] as $key) {
            if (isset($data[$key])) {
                $data[$key] = Decimal::kg($data[$key]);
            }
        }
        if (isset($data['final_harvest'])) {
            $data['final_harvest'] = (bool) $data['final_harvest'];
        }
        $occurred = Clock::utc($data['occurred_at']);
        if ($occurred->year < 2000 || $occurred->gt(now()->addMinutes(5))) {
            throw ValidationException::withMessages(['occurred_at' => 'Waktu kejadian harus antara tahun 2000 dan waktu sekarang.']);
        }
        $data['occurred_at'] = $occurred->format('Y-m-d H:i:s');
        ksort($data);
        $fingerprint = hash('sha256', json_encode([$kind, $data], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($actor, $kind, $data, $requestId, $fingerprint, $occurred): Model {
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            Gate::forUser($actor)->authorize('operate');
            $settings = Setting::query()->lockForUpdate()->findOrFail(1);
            $previous = OperationReceipt::query()->find($requestId);
            $modelClass = match ($kind) {
                'waste' => WasteIntakeLog::class,'feeding' => FeedingLog::class,'biomass' => BiomassLog::class,'harvest' => HarvestLog::class,'issue' => IssueReport::class
            };
            if ($previous) {
                if ($previous->user_id !== $actor->id || $previous->kind !== $kind || ! hash_equals($previous->payload_hash, $fingerprint)) {
                    throw ValidationException::withMessages(['request_id' => 'Permintaan sudah dipakai dengan data atau akun berbeda.']);
                }

                return $modelClass::query()->findOrFail($previous->record_id);
            }
            $batch = null;
            if (! empty($data['batch_id'])) {
                $batch = Batch::query()->lockForUpdate()->findOrFail($data['batch_id']);
                if ($batch->archived_at || ! in_array($batch->status, ['active', 'ready'], true)) {
                    throw ValidationException::withMessages(['batch_id' => 'Batch tidak aktif atau sudah diarsipkan.']);
                }
                if ($occurred->lt(Clock::utc($batch->started_on->format('Y-m-d').'T00:00'))) {
                    throw ValidationException::withMessages(['occurred_at' => 'Waktu kejadian mendahului tanggal mulai batch.']);
                }
            }
            $task = null;
            if (! empty($data['task_id'])) {
                $task = Task::query()->lockForUpdate()->findOrFail($data['task_id']);
                if ($task->status !== 'pending' || $task->kind !== $kind || $task->batch_id !== $batch?->id || ($task->assigned_to !== $actor->id && ! $actor->isOwner())) {
                    throw ValidationException::withMessages(['task_id' => 'Tugas tidak sesuai, bukan milik petugas, atau sudah selesai.']);
                }
            }
            if ($kind === 'feeding') {
                $intake = WasteIntakeLog::query()->lockForUpdate()->findOrFail($data['waste_intake_log_id']);
                if ($occurred->lt($intake->occurred_at)) {
                    throw ValidationException::withMessages(['occurred_at' => 'Pakan tidak boleh dicatat sebelum sampah diterima.']);
                }
                if (bccomp($data['weight_kg'], $intake->remainingKg(), 3) > 0) {
                    throw ValidationException::withMessages(['weight_kg' => 'Pakan melebihi sisa stok sampah.']);
                }
            }
            if ($kind === 'harvest') {
                if (bccomp(bcadd($data['maggot_kg'], $data['kasgot_kg'], 3), '0', 3) <= 0) {
                    throw ValidationException::withMessages(['maggot_kg' => 'Isi minimal satu hasil panen lebih dari nol.']);
                }
                if ($data['final_harvest'] && (
                    $batch->feedingLogs()->where('occurred_at', '>', $occurred)->exists() ||
                    $batch->harvestLogs()->where('occurred_at', '>', $occurred)->exists() ||
                    $batch->biomassLogs()->where('occurred_at', '>', $occurred)->exists()
                )) {
                    throw ValidationException::withMessages(['occurred_at' => 'Panen akhir tidak boleh mendahului log batch yang sudah ada.']);
                }
                $data['maggot_price'] = $settings->maggot_price;
                $data['kasgot_price'] = $settings->kasgot_price;
            }
            $record = $modelClass::query()->create([...$data, 'user_id' => $actor->id]);
            if ($kind === 'harvest' && $data['final_harvest']) {
                $batch->update(['status' => 'completed', 'completed_at' => $occurred]);
                $this->audit->record($actor, 'batch.completed', $batch);
                foreach ($batch->tasks()->where('status', 'pending')->when($task, fn ($query) => $query->whereKeyNot($task->id))->lockForUpdate()->get() as $cancelled) {
                    $cancelled->update(['status' => 'cancelled', 'cancellation_reason' => 'Batch telah selesai melalui panen akhir.']);
                    $this->audit->record($actor, 'task.cancelled', $cancelled);
                }
            }
            if ($task) {
                $task->update(['status' => 'completed', 'completed_at' => now()]);
                $this->audit->record($actor, 'task.completed', $task);
            }
            $this->audit->record($actor, $kind.'.recorded', $record, ['request_id' => $requestId]);
            OperationReceipt::query()->create(['id' => $requestId, 'user_id' => $actor->id, 'kind' => $kind, 'payload_hash' => $fingerprint, 'record_id' => $record->id]);

            return $record;
        }, 3);
    }

    public function completeTask(User $actor, int $taskId): void
    {
        Gate::forUser($actor)->authorize('operate');
        DB::transaction(function () use ($actor, $taskId): void {
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            Gate::forUser($actor)->authorize('operate');
            Setting::query()->lockForUpdate()->findOrFail(1);
            $task = Task::query()->lockForUpdate()->findOrFail($taskId);
            abort_unless($actor->isOwner() || $task->assigned_to === $actor->id, 403);
            if (! in_array($task->kind, ['cleaning', 'general'], true)) {
                throw ValidationException::withMessages(['task' => 'Tugas pakan/panen selesai hanya setelah log yang sesuai disimpan.']);
            }
            if ($task->status === 'completed') {
                return;
            }
            if ($task->status !== 'pending') {
                throw ValidationException::withMessages(['task' => 'Tugas telah dibatalkan.']);
            }
            $task->update(['status' => 'completed', 'completed_at' => now()]);
            $this->audit->record($actor,'task.completed',$task);
        }, 3);
    }
}
