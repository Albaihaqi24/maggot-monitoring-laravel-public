<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DeploymentCheckTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_production_check_rejects_local_settings_without_changing_data(): void
    {
        User::factory()->owner()->create();
        $this->artisan('maggot:deployment-check', ['--production' => true])->expectsOutputToContain('APP_ENV production')->expectsOutputToContain('BELUM')->assertFailed();
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('activity_logs', 0);
        $this->assertDatabaseCount('batches', 0);
    }
}
