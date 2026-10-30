<?php

namespace Tests\Feature;

use App\Livewire\Operations;
use App\Livewire\OperatorDashboard;
use App\Models\ActivityLog;
use App\Models\Batch;
use App\Models\FeedingLog;
use App\Models\Setting;
use App\Models\Task;
use App\Models\User;
use App\Models\WasteIntakeLog;
use App\Services\AuditService;
use App\Services\OperationsService;
use App\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OperationsTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-10-28T05:00:00Z'));
    }

    public function test_feeding_uses_real_stock_actor_from_session_and_retry_is_idempotent(): void
    {
        $user = User::factory()->active()->create();
        $other = User::factory()->active()->create();
        $batch = Batch::factory()->create();
        $waste = WasteIntakeLog::factory()->create(['weight_kg' => '10.500']);
        $id = (string) Str::uuid();
        $data = ['batch_id' => $batch->id, 'waste_intake_log_id' => $waste->id, 'weight_kg' => '3.125', 'occurred_at' => Clock::inputNow(), 'user_id' => $other->id];
        $service = app(OperationsService::class);
        $log = $service->record($user, 'feeding', $data, $id);
        $retry = $service->record($user, 'feeding', $data, $id);
        $this->assertSame($log->id, $retry->id);
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame('7.375', $waste->remainingKg());
        $this->assertDatabaseCount('feeding_logs', 1);
        $this->assertDatabaseCount('operation_receipts', 1);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $user->id, 'entity_id' => $log->id, 'action' => 'feeding.recorded']);
        try {
            $service->record($user, 'feeding', [...$data, 'weight_kg' => '4'], $id);
            $this->fail('Payload berbeda harus ditolak.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('feeding_logs', 1);
        }
    }

    public static function invalidWeights(): array
    {
        return [['0'], ['-1'], ['1.1234'], ['not-a-number'], ['1000001']];
    }

    #[DataProvider('invalidWeights')]
    public function test_invalid_waste_weights_never_write_logs(string $weight): void
    {
        $user = User::factory()->active()->create();
        Livewire::actingAs($user)->test(Operations::class)->set('form.type', 'Sayur')->set('form.weight_kg', $weight)->call('save')->assertHasErrors();
        $this->assertDatabaseCount('waste_intake_logs', 0);
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_insufficient_stock_keeps_task_pending(): void
    {
        $user = User::factory()->active()->create();
        $batch = Batch::factory()->create();
        $stock = WasteIntakeLog::factory()->create(['weight_kg' => '1']);
        $task = Task::factory()->create(['kind' => 'feeding', 'batch_id' => $batch->id, 'assigned_to' => $user->id]);
        try {
            app(OperationsService::class)->record($user, 'feeding', ['batch_id' => $batch->id, 'waste_intake_log_id' => $stock->id, 'task_id' => $task->id, 'weight_kg' => '2', 'occurred_at' => Clock::inputNow()], (string) Str::uuid());
            $this->fail('Stok tidak cukup.');
        } catch (ValidationException) {
            $this->assertSame('pending', $task->fresh()->status);
            $this->assertDatabaseCount('feeding_logs', 0);
            $this->assertDatabaseCount('activity_logs', 0);
        }
    }

    public function test_final_harvest_closes_batch_task_and_audit_atomically_and_snapshots_prices(): void
    {
        $user = User::factory()->active()->create();
        $batch = Batch::factory()->create();
        $task = Task::factory()->create(['kind' => 'harvest', 'batch_id' => $batch->id, 'assigned_to' => $user->id]);
        $other = Task::factory()->create(['batch_id' => $batch->id]);
        Setting::current()->update(['maggot_price' => '12000.50', 'kasgot_price' => '1000']);
        $data = ['batch_id' => $batch->id, 'task_id' => $task->id, 'maggot_kg' => '4.125', 'kasgot_kg' => '2', 'final_harvest' => true, 'occurred_at' => Clock::inputNow(), 'maggot_price' => '1'];
        $id = (string) Str::uuid();
        $service = app(OperationsService::class);
        $log = $service->record($user, 'harvest', $data, $id);
        $service->record($user, 'harvest', $data, $id);
        $this->assertSame('completed', $batch->fresh()->status);
        $this->assertSame('completed', $task->fresh()->status);
        $this->assertSame('cancelled', $other->fresh()->status);
        $this->assertSame('12000.50', $log->maggot_price);
        $this->assertDatabaseCount('harvest_logs', 1);
        $this->assertDatabaseCount('activity_logs', 4);
        Setting::current()->update(['maggot_price' => '999']);
        $this->assertSame('12000.50', $log->fresh()->maggot_price);
    }

    public function test_audit_failure_rolls_back_harvest_batch_and_task(): void
    {
        $user = User::factory()->active()->create();
        $batch = Batch::factory()->create();
        $task = Task::factory()->create(['kind' => 'harvest', 'batch_id' => $batch->id, 'assigned_to' => $user->id]);
        $this->mock(AuditService::class)->shouldReceive('record')->once()->andThrow(new \RuntimeException('Audit storage unavailable'));
        try {
            app(OperationsService::class)->record($user, 'harvest', ['batch_id' => $batch->id, 'task_id' => $task->id, 'maggot_kg' => '1', 'kasgot_kg' => '0', 'final_harvest' => true, 'occurred_at' => Clock::inputNow()], (string) Str::uuid());
            $this->fail('Audit failure must roll back.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Audit storage unavailable', $e->getMessage());
        }
        $this->assertSame('active', $batch->fresh()->status);
        $this->assertSame('pending', $task->fresh()->status);
        $this->assertDatabaseCount('harvest_logs', 0);
        $this->assertDatabaseCount('operation_receipts', 0);
    }

    public function test_operator_cannot_complete_others_tasks_or_manually_complete_feeding(): void
    {
        $user = User::factory()->active()->create();
        $other = Task::factory()->create();
        Livewire::actingAs($user)->test(OperatorDashboard::class)->call('completeTask', $other->id)->assertForbidden();
        $this->assertSame('pending', $other->fresh()->status);
        $feed = Task::factory()->create(['assigned_to' => $user->id, 'kind' => 'feeding', 'batch_id' => Batch::factory()]);
        Livewire::actingAs($user)->test(OperatorDashboard::class)->call('completeTask', $feed->id)->assertHasErrors('task');
        $this->assertSame('pending', $feed->fresh()->status);
    }

    public function test_audit_rows_cannot_be_updated_or_deleted_even_directly(): void
    {
        $log = ActivityLog::factory()->create();
        foreach (['update', 'delete'] as $operation) {
            try {
                if ($operation === 'update') {
                    $log->update(['action' => 'forged']);
                } else {
                    $log->delete();
                }$this->fail('Audit mutation must fail.');
            } catch (QueryException) {
                $this->assertDatabaseHas('activity_logs', ['id' => $log->id, 'action' => 'test.created']);
            }
        }
    }

    public function test_history_foreign_keys_prevent_deleting_batch(): void
    {
        $batch = Batch::factory()->create();
        FeedingLog::factory()->create(['batch_id' => $batch->id]);
        $this->expectException(QueryException::class);
        $batch->delete();
    }

    public function test_closed_batch_rejects_new_logs(): void
    {
        $user = User::factory()->active()->create();
        $batch = Batch::factory()->create(['status' => 'completed', 'completed_at' => now()]);
        $this->expectException(ValidationException::class);
        app(OperationsService::class)->record($user,'biomass',['batch_id' => $batch->id, 'weight_kg' => '2', 'occurred_at' => Clock::inputNow()],(string) Str::uuid());
    }
}
