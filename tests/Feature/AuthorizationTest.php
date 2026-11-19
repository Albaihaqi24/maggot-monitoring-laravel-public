<?php

namespace Tests\Feature;

use App\Livewire\Batches;
use App\Livewire\Finance;
use App\Livewire\Operations;
use App\Livewire\OperatorDashboard;
use App\Livewire\Operators;
use App\Livewire\OwnerDashboard;
use App\Livewire\Profile;
use App\Livewire\Settings;
use App\Livewire\Tasks;
use App\Models\Batch;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public static function ownerRoutes(): array
    {
        return array_map(fn ($path) => [$path], ['/owner', '/owner/operations', '/owner/profile', '/batches', '/tasks', '/operators', '/settings', '/finance', '/finance.csv', '/reports.csv?from=2026-01-01&until=2026-12-31']);
    }

    #[DataProvider('ownerRoutes')]
    public function test_operator_is_denied_owner_routes(string $path): void
    {
        $this->actingAs(User::factory()->active()->create())->get($path)->assertRedirect(route('session.recover'));
    }

    public static function ownerComponents(): array
    {
        return array_map(fn ($class) => [$class], [Batches::class, Finance::class, Operators::class, OwnerDashboard::class, Settings::class, Tasks::class]);
    }

    #[DataProvider('ownerComponents')]
    public function test_operator_cannot_mount_owner_components(string $class): void
    {
        Livewire::actingAs(User::factory()->active()->create())->test($class)->assertForbidden();
    }

    public function test_stale_session_and_livewire_actions_are_denied_after_deactivation(): void
    {
        $user = User::factory()->active()->create();
        $component = Livewire::actingAs($user)->test(Operations::class);
        $user->forceFill(['status' => 'inactive'])->save();
        $component->call('selectKind', 'harvest')->assertForbidden();
        $this->assertDatabaseCount('harvest_logs', 0);
        $this->actingAs($user)->get('/operations')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_profile_cannot_elevate_role_and_requires_old_password_for_email(): void
    {
        $user = User::factory()->active()->create();
        $profile = Livewire::actingAs($user)->test(Profile::class);
        $profile->set('email', 'changed@example.test')->call('save')->assertHasErrors('current_password');
        $this->assertSame($user->email, $user->fresh()->email);
        $this->assertSame('operator', $user->fresh()->role);
        $profile->set('current_password', 'test-password-only')->call('save')->assertHasNoErrors();
        $this->assertSame('changed@example.test', $user->fresh()->email);
    }

    public function test_guest_cannot_reach_dashboard(): void
    {
        $this->get('/owner')->assertRedirect(route('login'));
        $this->get('/operations')->assertRedirect(route('login'));
    }

    public function test_owner_action_rechecks_role_after_component_was_mounted(): void
    {
        $owner = User::factory()->owner()->create();
        $batch = Batch::factory()->create(['created_by' => $owner->id]);
        $component = Livewire::actingAs($owner)->test(Batches::class);
        $owner->forceFill(['role' => 'operator'])->save();
        $component->call('archive', $batch->id)->assertForbidden();
        $this->assertNull($batch->fresh()->archived_at);
    }

    public function test_operator_operations_cannot_continue_after_switching_to_owner_account(): void
    {
        $operator = User::factory()->active()->create();
        $owner = User::factory()->owner()->create();
        $component = Livewire::actingAs($operator)->test(Operations::class);
        $this->actingAs($owner);
        $component->call('selectKind', 'harvest')->assertStatus(409);
    }

    public function test_owner_cannot_enter_operator_dashboard(): void
    {
        $owner = User::factory()->owner()->create();
        foreach (['/operator', '/operator/operations', '/operator/profile'] as $path) {
            $this->actingAs($owner)->get($path)->assertRedirect(route('session.recover'));
        }
        Livewire::actingAs($owner)->test(OperatorDashboard::class)->assertForbidden();
    }

    public function test_operator_navigation_and_legacy_links_stay_in_operator_workspace(): void
    {
        $operator = User::factory()->active()->create();
        $this->actingAs($operator)->get('/operator/operations')->assertOk()
            ->assertSee('Ruang kerja Operator')->assertSee(route('operator.operations'), false)
            ->assertSee(route('operator.profile'), false)->assertDontSee('Ruang kerja Owner')
            ->assertDontSee(route('owner.dashboard'), false)->assertDontSee(route('owner.operations'), false)
            ->assertDontSee(route('finance'), false)->assertDontSee(route('operators'), false);
        $this->get('/operations?kind=harvest&batch=12&task=34&role=owner')
            ->assertRedirect(route('operator.operations', ['kind' => 'harvest', 'task' => '34', 'batch' => '12']));
        $this->get('/profile')->assertRedirect(route('operator.profile'));
        $this->get('/dashboard')->assertRedirect(route('operator.dashboard'));
        $this->assertSame('operator', $operator->fresh()->role);
    }

    public function test_owner_navigation_stays_in_owner_workspace(): void
    {
        $this->actingAs(User::factory()->owner()->create())->get('/owner/operations')
            ->assertRedirect(route('owner.dashboard', ['operator_only' => 1]));
        $this->get('/owner/profile')->assertOk()
            ->assertSee('Ruang kerja Owner')->assertDontSee('Catat operasional')
            ->assertSee(route('owner.profile'), false)->assertDontSee(route('operator.operations'), false);
        $this->get('/operations?kind=feeding')->assertRedirect(route('owner.operations', ['kind' => 'feeding']));
        $this->get('/profile')->assertRedirect(route('owner.profile'));
        $this->get('/dashboard')->assertRedirect(route('owner.dashboard'));
    }

    public function test_stale_operations_cannot_write_as_a_different_operator(): void
    {
        $first = User::factory()->active()->create();
        $second = User::factory()->active()->create();
        $component = Livewire::actingAs($first)->test(Operations::class)
            ->set('form.type', 'Isian akun pertama')->set('form.weight_kg', '2');
        $this->actingAs($second);
        $component->call('save')->assertStatus(409);
        $this->assertDatabaseCount('waste_intake_logs', 0);
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_stale_operations_are_denied_when_the_same_users_role_changes(): void
    {
        $user = User::factory()->active()->create();
        $component = Livewire::actingAs($user)->test(Operations::class);
        $user->forceFill(['role' => 'owner'])->save();
        $component->call('selectKind', 'harvest')->assertStatus(409);
    }

    public function test_stale_profile_cannot_update_the_newly_logged_in_account(): void
    {
        $first = User::factory()->active()->create();
        $second = User::factory()->active()->create();
        $component = Livewire::actingAs($first)->test(Profile::class)->set('name', 'Nama akun pertama');
        $this->actingAs($second);
        $component->call('save')->assertStatus(409);
        $this->assertSame($first->name, $first->fresh()->name);
        $this->assertSame($second->name, $second->fresh()->name);
    }

    public function test_stale_operator_dashboard_cannot_render_another_operators_history(): void
    {
        $component = Livewire::actingAs(User::factory()->active()->create())->test(OperatorDashboard::class);
        $this->actingAs(User::factory()->active()->create());
        $component->call('$refresh')->assertStatus(409);
    }

    public static function identityProperties(): array
    {
        return [['contextUserId', 999], ['contextRole', 'owner']];
    }

    #[DataProvider('identityProperties')]
    public function test_client_cannot_change_the_bound_identity(string $property, int|string $value): void
    {
        $component = Livewire::actingAs(User::factory()->active()->create())->test(Operations::class);
        $this->expectException(CannotUpdateLockedPropertyException::class);
        $component->set($property, $value);
    }
}
