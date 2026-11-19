<?php

namespace Tests\Feature;

use App\Livewire\Operations;
use App\Livewire\Tasks;
use App\Models\Batch;
use App\Models\Task;
use App\Models\User;
use App\Models\WasteIntakeLog;
use App\Services\OperationsService;
use App\Support\Clock;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OwnerExecutionTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_owner_cannot_mount_the_operational_form(): void
    {
        Livewire::actingAs(User::factory()->owner()->create())->test(Operations::class)->assertForbidden();
    }

    public function test_owner_cannot_assign_a_field_task_to_themselves(): void
    {
        $owner = User::factory()->owner()->create();
        Livewire::actingAs($owner)->test(Tasks::class)->set('title', 'Tugas khusus Petugas')->set('kind', 'general')
            ->set('assigned_to', (string) $owner->id)->call('save')->assertHasErrors('assigned_to');
        $this->assertDatabaseCount('tasks', 0);
    }

    public static function operationKinds(): array
    {
        return [['waste'], ['feeding'], ['biomass'], ['harvest'], ['issue']];
    }

    #[DataProvider('operationKinds')]
    public function test_owner_cannot_record_any_field_operation_through_the_service(string $kind): void
    {
        $owner = User::factory()->owner()->create();
        $batch = Batch::factory()->create(['created_by' => $owner->id]);
        $stock = WasteIntakeLog::factory()->create(['weight_kg' => '10', 'occurred_at' => now()->subDay()]);
        $data = ['occurred_at' => Clock::inputNow()] + match ($kind) {
            'waste' => ['type' => 'Sayur uji', 'weight_kg' => '2'],
            'feeding' => ['batch_id' => $batch->id, 'waste_intake_log_id' => $stock->id, 'weight_kg' => '2'],
            'biomass' => ['batch_id' => $batch->id, 'weight_kg' => '2'],
            'harvest' => ['batch_id' => $batch->id, 'maggot_kg' => '2', 'kasgot_kg' => '1', 'final_harvest' => false],
            'issue' => ['batch_id' => $batch->id, 'severity' => 'low', 'description' => 'Pemeriksaan uji'],
        };
        try {
            app(OperationsService::class)->record($owner, $kind, $data, (string) Str::uuid());
            $this->fail('Owner tidak boleh mencatat pekerjaan Petugas.');
        } catch (AuthorizationException) {
            $this->assertDatabaseCount('waste_intake_logs', 1);
            foreach (['feeding_logs', 'biomass_logs', 'harvest_logs', 'issue_reports', 'operation_receipts', 'activity_logs'] as $table) {
                $this->assertDatabaseCount($table, 0);
            }
            $this->assertSame('10.000', $stock->fresh()->weight_kg);
        }
    }

    public static function assigneeRoles(): array
    {
        return [['owner'], ['operator']];
    }

    #[DataProvider('assigneeRoles')]
    public function test_owner_cannot_complete_even_a_legacy_task_assigned_to_owner(string $role): void
    {
        $owner = User::factory()->owner()->create();
        $assignee = $role === 'owner' ? $owner : User::factory()->active()->create();
        $task = Task::factory()->create(['assigned_to' => $assignee->id, 'created_by' => $owner->id]);
        try {
            app(OperationsService::class)->completeTask($owner, $task->id);
            $this->fail('Owner tidak boleh menyelesaikan tugas lapangan.');
        } catch (AuthorizationException) {
            $this->assertSame('pending', $task->fresh()->status);
            $this->assertNull($task->fresh()->completed_at);
            $this->assertDatabaseCount('activity_logs', 0);
        }
    }

    public function test_owner_can_manage_tasks_but_only_active_operators_are_offered_as_assignees(): void
    {
        $owner = User::factory()->owner()->create();
        $operator = User::factory()->active()->create();
        User::factory()->create();
        User::factory()->inactive()->create();
        Livewire::actingAs($owner)->test(Tasks::class)
            ->assertViewHas('staff', fn ($staff) => $staff->modelKeys() === [$operator->id])
            ->set('title', 'Tugas Operator')->set('kind', 'general')->set('assigned_to', (string) $operator->id)
            ->call('save')->assertHasNoErrors();
        $task = Task::query()->sole();
        $this->assertSame($owner->id, $task->created_by);
        $this->assertSame($operator->id, $task->assigned_to);
        app(OperationsService::class)->completeTask($operator, $task->id);
        $this->assertSame('completed', $task->fresh()->status);
        $this->assertDatabaseHas('activity_logs', ['action' => 'task.completed', 'user_id' => $operator->id, 'entity_id' => $task->id]);
        $this->actingAs($owner)->get('/owner')->assertOk()->assertDontSee('Catat operasional');
        $this->get('/owner/profile')->assertOk();
        $this->get('/owner/operations')->assertRedirect(route('owner.dashboard', ['operator_only' => 1]));
        $this->get('/owner?operator_only=1')->assertOk()->assertSee('Pencatatan operasional dan penyelesaian tugas hanya untuk Petugas.');
    }
}
