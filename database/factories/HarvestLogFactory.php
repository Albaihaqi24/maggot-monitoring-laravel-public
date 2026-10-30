<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\HarvestLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<HarvestLog> */
class HarvestLogFactory extends Factory
{
    public function definition(): array
    {
        return ['batch_id' => Batch::factory(), 'user_id' => User::factory()->active(), 'maggot_kg' => '5.000', 'kasgot_kg' => '10.000', 'maggot_price' => '10000.00', 'kasgot_price' => '1000.00', 'final_harvest' => false, 'occurred_at' => now()];
    }
}
