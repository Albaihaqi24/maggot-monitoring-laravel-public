<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_registration_ignores_role_and_stays_pending(): void
    {
        $this->post('/register', ['name' => 'Operator Baru', 'email' => 'baru@example.test', 'password' => 'secure-test-password', 'password_confirmation' => 'secure-test-password', 'role' => 'owner', 'status' => 'active'])->assertRedirect(route('pending'));
        $user = User::query()->sole();
        $this->assertSame('operator', $user->role);
        $this->assertSame('pending', $user->status);
        $this->assertTrue(Hash::check('secure-test-password', $user->password));
        $this->assertAuthenticatedAs($user);
        $this->get('/operations')->assertRedirect(route('pending'));
        $this->assertDatabaseHas('activity_logs', ['user_id' => $user->id, 'action' => 'operator.registered']);
    }

    public function test_owner_login_and_logout(): void
    {
        $owner = User::factory()->owner()->create();
        $this->post('/login', ['email' => $owner->email, 'password' => 'test-password-only'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($owner);
        $this->get('/owner')->assertOk()->assertSee('Estimasi pendapatan');
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_invalid_login_is_rate_limited(): void
    {
        $user = User::factory()->active()->create();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => $user->email, 'password' => 'test-password-only'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->inactive()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'test-password-only'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_reset_link_changes_password_and_cannot_be_reused(): void
    {
        Notification::fake();
        $user = User::factory()->active()->create();
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
        $token = '';
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$token) {
            $token = $notification->token;

            return true;
        });
        $data = ['token' => $token, 'email' => $user->email, 'password' => 'new-secure-password', 'password_confirmation' => 'new-secure-password'];
        $this->post('/reset-password', $data)->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('new-secure-password', $user->fresh()->password));
        $this->assertDatabaseHas('activity_logs', ['user_id' => $user->id, 'action' => 'password.reset']);
        $this->post('/reset-password', $data)->assertSessionHasErrors('email');
    }

    public function test_first_owner_is_interactive_and_cannot_be_bootstrapped_twice(): void
    {
        $this->artisan('maggot:create-owner')->expectsQuestion('Nama Owner', 'Pemilik Uji')->expectsQuestion('Email Owner', 'owner@example.test')->expectsQuestion('Kata sandi Owner (minimal 12 karakter)', 'long-test-secret-123')->expectsQuestion('Ulangi kata sandi Owner', 'long-test-secret-123')->assertSuccessful();
        $owner = User::query()->sole();
        $this->assertSame('owner', $owner->role);
        $this->assertSame('active', $owner->status);
        $this->assertTrue(Hash::check('long-test-secret-123', $owner->password));
        $this->artisan('maggot:create-owner')->assertFailed();
        $this->assertDatabaseCount('users',1);
    }
}
