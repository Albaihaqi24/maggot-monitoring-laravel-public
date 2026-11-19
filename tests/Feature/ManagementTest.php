<?php

namespace Tests\Feature;

use App\Livewire\Batches;
use App\Livewire\Operators;
use App\Livewire\Settings;
use App\Livewire\Tasks;
use App\Models\Batch;
use App\Models\FeedingLog;
use App\Models\Task;
use App\Models\User;
use App\Services\ManagementService;
use App\Support\Clock;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class ManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_owner_approves_operator_then_deactivates_and_revokes_sessions(): void
    {
        $owner = User::factory()->owner()->create();
        $operator = User::factory()->create();
        Livewire::actingAs($owner)->test(Operators::class)->call('setStatus', $operator->id, true)->assertHasNoErrors();
        $this->assertSame('active', $operator->fresh()->status);
        DB::table('sessions')->insert(['id' => 'test-old-session', 'user_id' => $operator->id, 'payload' => '', 'last_activity' => time()]);
        Livewire::actingAs($owner)->test(Operators::class)->call('setStatus', $operator->id, false)->assertHasNoErrors();
        $this->assertSame('inactive', $operator->fresh()->status);
        $this->assertDatabaseMissing('sessions', ['id' => 'test-old-session']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'operator.approved', 'entity_id' => $operator->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'operator.deactivated', 'entity_id' => $operator->id]);
    }

    public function test_owner_cannot_change_own_account_via_operator_action(): void
    {
        $owner = User::factory()->owner()->create();
        Livewire::actingAs($owner)->test(Operators::class)->call('setStatus', $owner->id, false)->assertForbidden();
        $this->assertSame('active', $owner->fresh()->status);
    }

    public function test_batch_task_forms_and_archive_preserve_history(): void
    {
        $owner = User::factory()->owner()->create();
        $operator = User::factory()->active()->create();
        Livewire::actingAs($owner)->test(Batches::class)->set('code', 'TEST-001')->set('rack', 'Rak A')->set('egg_weight_grams', '20,125')->set('started_on', Clock::localNow()->toDateString())->set('estimated_harvest_on', Clock::localNow()->addDays(14)->toDateString())->call('save')->assertHasNoErrors();
        $batch = Batch::query()->sole();
        $this->assertSame('20.125', $batch->egg_weight_grams);
        Livewire::actingAs($owner)->test(Tasks::class)->set('title', 'Pakan pagi')->set('kind', 'feeding')->set('batch_id', (string) $batch->id)->set('assigned_to', (string) $operator->id)->call('save')->assertHasNoErrors();
        FeedingLog::factory()->create(['batch_id' => $batch->id]);
        app(ManagementService::class)->archiveBatch($owner, $batch->id);
        $this->assertNotNull($batch->fresh()->archived_at);
        $this->assertDatabaseCount('feeding_logs', 1);
        $this->assertSame('cancelled', Task::query()->sole()->status);
    }

    public function test_pending_user_cannot_be_assigned_task(): void
    {
        $owner = User::factory()->owner()->create();
        $pending = User::factory()->create();
        Livewire::actingAs($owner)->test(Tasks::class)->set('title', 'Periksa rak')->set('kind', 'general')->set('assigned_to', (string) $pending->id)->call('save')->assertHasErrors('assigned_to');
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_task_form_explains_completed_batches_and_general_task_saves_without_batch(): void
    {
        $owner = User::factory()->owner()->create();
        $operator = User::factory()->active()->create();
        Batch::factory()->create(['status' => 'completed', 'completed_at' => now()]);
        $due = Clock::localNow()->addDay()->format('Y-m-d\TH:i');
        $component = Livewire::actingAs($owner)->test(Tasks::class)
            ->set('kind', 'harvest')->assertSee('Belum ada batch aktif atau siap panen.')
            ->assertDontSee('Tanpa batch (tugas umum/kebersihan)')
            ->set('title', 'Tugas yang dipertahankan')->set('assigned_to', (string) $operator->id)->set('due_at', $due)
            ->call('save')->assertHasErrors('batch_id')
            ->assertSet('title', 'Tugas yang dipertahankan')->assertSet('assigned_to', (string) $operator->id);
        $this->assertDatabaseCount('tasks', 0);
        $component->set('kind', 'general')->assertHasNoErrors('batch_id')
            ->assertSee('Tanpa batch (tugas umum/kebersihan)')->assertDontSee('Belum ada batch aktif atau siap panen.')
            ->call('save')->assertHasNoErrors();
        $task = Task::query()->sole();
        $this->assertNull($task->batch_id);
        $this->assertSame($operator->id, $task->assigned_to);
        $this->assertSame($owner->id, $task->created_by);
        $this->assertTrue($task->due_at->equalTo(Clock::utc($due)));
        $this->actingAs($owner)->get('/tasks')->assertOk()->assertSee('Tugas yang dipertahankan');
    }

    public function test_harvest_task_form_persists_selected_batch_and_staff_after_refresh(): void
    {
        $owner = User::factory()->owner()->create();
        $operator = User::factory()->active()->create();
        $batch = Batch::factory()->create(['status' => 'ready']);
        Livewire::actingAs($owner)->test(Tasks::class)->set('kind', 'harvest')
            ->set('title', 'Panen sesuai batch')->set('batch_id', (string) $batch->id)
            ->set('assigned_to', (string) $operator->id)->call('save')->assertHasNoErrors();
        $task = Task::query()->sole();
        $this->assertSame($batch->id, $task->batch_id);
        $this->assertSame($operator->id, $task->assigned_to);
        $this->assertSame('harvest', $task->kind);
        $this->assertDatabaseHas('activity_logs', ['action' => 'task.created', 'entity_id' => $task->id, 'user_id' => $owner->id]);
        $this->actingAs($owner)->get('/tasks')->assertOk()->assertSee('Panen sesuai batch')->assertSee($batch->code)->assertSee($operator->name);
    }

    public function test_settings_validate_and_save_harvest_prices(): void
    {
        $owner = User::factory()->owner()->create();
        $component = Livewire::actingAs($owner)->test(Settings::class);
        $component->set('values.maggot_price', '-1')->set('values.kasgot_price', '1000')->call('save')->assertHasErrors('maggot_price');
        $component->set('values.maggot_price', '12000')->call('save')->assertHasNoErrors();
        $this->assertDatabaseHas('settings', ['id' => 1, 'maggot_price' => '12000.00', 'kasgot_price' => '1000.00']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'settings.updated', 'user_id' => $owner->id]);
    }

    public function test_explicit_demo_is_not_automatic_and_is_repeat_safe(): void
    {
        $owner = User::factory()->owner()->create();
        $operator = User::factory()->active()->create();
        $this->seed();
        $this->assertDatabaseCount('batches', 0);
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);
        $this->assertDatabaseCount('batches', 1);
        $this->assertDatabaseCount('waste_intake_logs', 1);
        $this->assertDatabaseCount('feeding_logs', 1);
        $this->assertDatabaseHas('batches', ['code' => 'DEMO-001', 'created_by' => $owner->id]);
        $this->assertDatabaseHas('waste_intake_logs', ['user_id' => $operator->id]);
        $this->assertDatabaseHas('feeding_logs', ['user_id' => $operator->id]);
    }

    public function test_demo_without_approved_operator_writes_nothing(): void
    {
        User::factory()->owner()->create();
        User::factory()->create();
        try {
            $this->seed(DemoSeeder::class);
            $this->fail('Demo memerlukan pelaksana Operator aktif.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Demo memerlukan Operator aktif yang sudah disetujui Owner.', $exception->getMessage());
            $this->assertDatabaseCount('batches', 0);
            $this->assertDatabaseCount('waste_intake_logs', 0);
        }
    }
}
