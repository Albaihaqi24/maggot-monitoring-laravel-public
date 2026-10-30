<?php

namespace Tests\Feature;

use App\Livewire\Batches;
use App\Livewire\Operations;
use App\Livewire\Operators;
use App\Livewire\OwnerDashboard;
use App\Livewire\Profile;
use App\Livewire\Settings;
use App\Livewire\Tasks;
use App\Models\Batch;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public static function ownerRoutes(): array
    {
        return array_map(fn ($path) => [$path], ['/owner', '/batches', '/tasks', '/operators', '/settings', '/reports.csv?from=2026-01-01&until=2026-12-31']);
    }

    #[DataProvider('ownerRoutes')]
    public function test_operator_is_denied_owner_routes(string $path): void
    {
        $this->actingAs(User::factory()->active()->create())->get($path)->assertForbidden();
    }

    public static function ownerComponents(): array
    {
        return array_map(fn ($class) => [$class], [Batches::class, Operators::class, OwnerDashboard::class, Settings::class, Tasks::class]);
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
}
