<?php

namespace Tests\Feature;

use App\Livewire\Operations;
use App\Livewire\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SessionNavigationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_owner_on_old_operator_url_is_sent_to_session_recovery(): void
    {
        $this->actingAs(User::factory()->owner()->create())->get('/operator/operations')
            ->assertRedirect('/session/recover');
    }

    public function test_recovery_sends_guest_to_login_with_notice(): void
    {
        $this->get('/session/recover')->assertRedirect('/login?session_changed=1');
        $this->get('/login?session_changed=1')->assertOk()->assertSee('Sesi akun telah berubah atau berakhir')->assertSee('Silakan login kembali.');
    }

    public static function activeRoles(): array
    {
        return [['owner', '/owner', 'Owner', '/operator'], ['operator', '/operator', 'Operator', '/owner']];
    }

    #[DataProvider('activeRoles')]
    public function test_recovery_keeps_current_account_and_opens_only_its_workspace(string $role, string $target, string $label, string $other): void
    {
        $user = User::factory()->active()->create(['role' => $role]);
        $this->actingAs($user)->get('/session/recover?next=https://example.com')
            ->assertRedirect($target.'?session_changed=1')
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->assertAuthenticatedAs($user);
        $this->get($target.'?session_changed=1')->assertOk()->assertSee('Ruang kerja '.$label)
            ->assertSee('Sesi akun telah berubah atau berakhir')->assertSee('data-testid="session-notice"', false)
            ->assertSee('Akun aktif: '.$user->name.' ('.$label.').');
        $this->get($other)->assertRedirect(route('session.recover'));
        $this->assertSame($role, $user->fresh()->role);
    }

    public function test_pending_account_recovers_to_pending_without_operator_access(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/session/recover')->assertRedirect('/pending?session_changed=1');
        $this->get('/pending?session_changed=1')->assertOk()->assertSee('Sesi akun telah berubah atau berakhir');
        $this->get('/operator/operations')->assertRedirect('/pending');
        $this->assertSame('pending', $user->fresh()->status);
    }

    public function test_inactive_account_recovers_to_login_and_is_logged_out(): void
    {
        $user = User::factory()->inactive()->create();
        $this->actingAs($user)->get('/session/recover')->assertRedirect('/login?session_changed=1');
        $this->assertGuest();
        $this->assertSame('inactive', $user->fresh()->status);
    }

    public function test_deleted_account_recovers_to_login(): void
    {
        $user = User::factory()->active()->create();
        $user->delete();
        $this->actingAs($user)->get('/session/recover')->assertRedirect('/login?session_changed=1');
        $this->assertGuest();
    }

    public function test_livewire_role_mismatch_returns_a_dedicated_conflict_not_owner_content(): void
    {
        $this->actingAs(User::factory()->active()->create())
            ->withHeader('X-Livewire', 'true')->getJson('/owner/operations')
            ->assertStatus(409)->assertExactJson(['code' => 'SESSION_CHANGED']);
    }

    public static function accountSwitches(): array
    {
        return [['owner', 'operator'], ['operator', 'owner']];
    }

    #[DataProvider('accountSwitches')]
    public function test_stale_forms_are_stopped_before_validation_or_write(string $oldRole, string $newRole): void
    {
        $old = User::factory()->active()->create(['role' => $oldRole]);
        $current = User::factory()->active()->create(['role' => $newRole]);
        $component = Livewire::actingAs($old)->test($oldRole === 'owner' ? Profile::class : Operations::class);
        if ($oldRole === 'owner') {
            $component->set('name', 'Data akun lama');
        } else {
            $component->set('form.type', 'Data akun lama')->set('form.weight_kg', '2');
        }
        $this->actingAs($current);
        $component->call('save')->assertStatus(409)->assertJson(['code' => 'SESSION_CHANGED']);
        $this->assertDatabaseCount('waste_intake_logs', 0);
        $this->assertDatabaseCount('activity_logs', 0);
        $this->assertSame($old->name, $old->fresh()->name);
        $this->assertSame($current->name, $current->fresh()->name);
    }

    public function test_expired_form_recovers_without_replaying_the_post(): void
    {
        Route::post('/_test/expired-session', fn () => abort(419));
        $this->post('/_test/expired-session', ['weight_kg' => '9'])->assertRedirect('/session/recover');
        $this->postJson('/_test/expired-session')->assertStatus(419);
        $this->withHeader('X-Livewire', 'true')->post('/_test/expired-session')->assertStatus(419);
        $this->assertDatabaseCount('waste_intake_logs', 0);
    }

    public function test_owner_and_operator_have_distinct_task_navigation(): void
    {
        $this->actingAs(User::factory()->owner()->create())->get('/owner')->assertOk()
            ->assertSee('Jadwal &amp; tugas', false)->assertDontSee('Checklist tugas saya')
            ->assertDontSee('href="'.route('operator.dashboard').'"', false)->assertDontSee(route('operator.operations'), false);
        $this->actingAs(User::factory()->active()->create())->get('/operator')->assertOk()
            ->assertSee('Checklist tugas saya')->assertDontSee('Jadwal &amp; tugas', false)
            ->assertDontSee(route('tasks'), false)->assertDontSee(route('owner.dashboard'), false);
    }
}
