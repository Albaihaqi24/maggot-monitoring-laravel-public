<?php

namespace Tests\Feature;

use App\Livewire\Operations;
use App\Livewire\OperatorDashboard;
use App\Models\Batch;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardLayoutTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_owner_sees_four_main_kpis_in_required_order(): void
    {
        $this->actingAs(User::factory()->owner()->create())->get('/owner')->assertOk()->assertSeeInOrder(['Panen maggot', 'Sampah terolah', 'Estimasi pendapatan', 'FCR', 'Panen kasgot'])->assertSee('data-testid="main-kpis"', false)->assertSee('aria-current="page"', false)->assertSee('Buka navigasi');
    }

    public function test_operator_sees_actions_and_only_available_ready_batches(): void
    {
        $user = User::factory()->active()->create();
        Batch::factory()->create(['code' => 'READY-VISIBLE', 'status' => 'ready']);
        Batch::factory()->create(['code' => 'ARCHIVED-HIDDEN', 'status' => 'ready', 'archived_at' => now()]);
        Batch::factory()->create(['code' => 'ACTIVE-HIDDEN', 'status' => 'active']);
        Livewire::actingAs($user)->test(OperatorDashboard::class)->assertSee('Sampah masuk')->assertSee('Beri pakan')->assertSee('Timbang biomassa')->assertSee('Laporkan masalah')->assertSee('READY-VISIBLE')->assertDontSee('ARCHIVED-HIDDEN')->assertDontSee('ACTIVE-HIDDEN')->assertDontSee('Estimasi pendapatan');
    }

    public function test_ready_batch_link_prefills_harvest_and_rejects_archived_batch(): void
    {
        $user = User::factory()->active()->create();
        $ready = Batch::factory()->create(['status' => 'ready']);
        Livewire::actingAs($user)->withQueryParams(['kind' => 'harvest', 'batch' => $ready->id])->test(Operations::class)->assertSet('form.kind', 'harvest')->assertSet('form.batch_id', (string) $ready->id);
        $ready->update(['archived_at' => now()]);
        $this->actingAs($user)->get('/operator/operations?kind=harvest&batch='.$ready->id)->assertNotFound();
    }

    public function test_failed_submission_keeps_operator_input_and_writes_nothing(): void
    {
        Livewire::actingAs(User::factory()->active()->create())->test(Operations::class)->set('form.type', 'Sisa sayur yang belum disimpan')->set('form.weight_kg', '-2')->call('save')->assertHasErrors('form.weight_kg')->assertSet('form.type', 'Sisa sayur yang belum disimpan')->assertSet('form.weight_kg', '-2');
        $this->assertDatabaseCount('waste_intake_logs', 0);
    }
}
