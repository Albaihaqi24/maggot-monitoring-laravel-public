<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\FeedingLog;
use App\Models\User;
use App\Models\WasteIntakeLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FeedingLog> */
class FeedingLogFactory extends Factory
{
    public function definition(): array
    {
        return ['batch_id' => Batch::factory(), 'waste_intake_log_id' => WasteIntakeLog::factory(), 'user_id' => User::factory()->active(), 'weight_kg' => '10.000', 'occurred_at' => now()];
    }
}
