<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\BiomassLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BiomassLog> */
class BiomassLogFactory extends Factory
{
    public function definition(): array
    {
        return ['batch_id' => Batch::factory(), 'user_id' => User::factory()->active(), 'weight_kg' => '2.000', 'occurred_at' => now()];
    }
}
