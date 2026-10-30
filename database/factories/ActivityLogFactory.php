<?php

namespace Database\Factories;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ActivityLog> */
class ActivityLogFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory()->active(), 'action' => 'test.created', 'entity_type' => 'test', 'entity_id' => null, 'metadata' => null];
    }
}
