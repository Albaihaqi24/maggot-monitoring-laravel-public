<?php

namespace Tests\Feature;

use App\Livewire\Batches;
use App\Livewire\Operations;
use App\Livewire\Operators;
use App\Models\Batch;
use App\Models\Setting;
use App\Models\Task;
use App\Models\User;
use App\Models\WasteIntakeLog;
use App\Services\DashboardService;
use App\Services\ManagementService;
use App\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class WorkflowTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_owner_operator_cultivation_and_csv_workflow(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-28T05:00:00Z'));
        $this->artisan('maggot:create-owner')->expectsQuestion('Nama Owner', 'Owner Workflow')->expectsQuestion('Email Owner', 'workflow-owner@example.test')->expectsQuestion('Kata sandi Owner (minimal 12 karakter)', 'workflow-secret-123')->expectsQuestion('Ulangi kata sandi Owner', 'workflow-secret-123')->assertSuccessful();
        $owner = User::query()->sole();
        $this->post('/register', ['name' => 'Operator Workflow', 'email' => 'workflow-op@example.test', 'password' => 'operator-secret-123', 'password_confirmation' => 'operator-secret-123'])->assertRedirect(route('pending'));
        $operator = User::query()->where('role', 'operator')->sole();
        $this->get('/operations')->assertRedirect(route('pending'));
        Livewire::actingAs($owner)->test(Operators::class)->call('setStatus', $operator->id, true)->assertHasNoErrors();
        Livewire::actingAs($owner)->test(Batches::class)->set('code', 'WF-001')->set('rack', 'Rak workflow')->set('started_on', Clock::localNow()->toDateString())->set('estimated_harvest_on', Clock::localNow()->addDays(10)->toDateString())->set('egg_weight_grams', '10')->call('save')->assertHasNoErrors();
        $batch = Batch::query()->sole();
        Setting::current()->update(['maggot_price' => '10000', 'kasgot_price' => '1000']);
        $this->post('/logout');
        $this->post('/login', ['email' => $operator->email, 'password' => 'operator-secret-123'])->assertRedirect(route('dashboard'));
        $this->get('/operator')->assertOk();
        $form = Livewire::actingAs($operator->fresh())->test(Operations::class);
        $form->set('form.type', 'Sayur workflow')->set('form.weight_kg', '20')->call('save')->assertHasNoErrors();
        $intake = WasteIntakeLog::query()->sole();
        $task = app(ManagementService::class)->createTask($owner, ['title' => 'Pakan workflow', 'kind' => 'feeding', 'batch_id' => $batch->id, 'assigned_to' => $operator->id, 'due_at' => Clock::inputNow()]);
        $form->call('selectKind', 'feeding')->set('form.batch_id', (string) $batch->id)->set('form.waste_intake_log_id', (string) $intake->id)->set('form.task_id', (string) $task->id)->set('form.weight_kg', '10')->call('save')->assertHasNoErrors();
        $this->assertSame('completed', $task->fresh()->status);
        $form->call('selectKind', 'biomass')->set('form.batch_id', (string) $batch->id)->set('form.weight_kg', '2.5')->call('save')->assertHasNoErrors();
        $form->call('selectKind', 'harvest')->set('form.batch_id', (string) $batch->id)->set('form.maggot_kg', '2')->set('form.kasgot_kg', '3')->set('form.final_harvest', true)->call('save')->assertHasNoErrors();
        $this->assertSame('completed', $batch->fresh()->status);
        $this->assertDatabaseCount('biomass_logs', 1);
        $kpi = app(DashboardService::class)->ownerKpis($owner, '2026-10');
        $this->assertSame('5.000', $kpi['fcr']);
        $this->assertSame(0, bccomp('23000', $kpi['income'], 2));
        $this->get('/reports.csv?from=2026-10-28&until=2026-10-28')->assertRedirect(route('session.recover'));
        $response = $this->actingAs($owner)->get('/reports.csv?from=2026-10-28&until=2026-10-28')->assertOk();
        $this->assertStringContainsString('panen', $response->streamedContent());
    }

    public function test_task_link_prefills_only_the_assigned_operators_task(): void
    {
        $operator = User::factory()->active()->create();
        $task = Task::factory()->create(['kind' => 'feeding', 'batch_id' => Batch::factory(), 'assigned_to' => $operator->id]);
        Livewire::actingAs($operator)->withQueryParams(['kind' => 'feeding', 'task' => $task->id])->test(Operations::class)->assertSet('form.kind', 'feeding')->assertSet('form.task_id', (string) $task->id)->assertSet('form.batch_id', (string) $task->batch_id);
        $other = Task::factory()->create(['kind' => 'feeding', 'batch_id' => Batch::factory()]);
        $this->actingAs($operator)->get('/operator/operations?kind=feeding&task='.$other->id)->assertNotFound();
    }

    public function test_overlong_utf8_password_is_validation_error_not_server_error(): void
    {
        $password = str_repeat('é', 37);
        $this->post('/register', ['name' => 'Operator', 'email' => 'length@example.test', 'password' => $password, 'password_confirmation' => $password])->assertSessionHasErrors('password');
        $this->assertDatabaseCount('users', 0);
    }
}
