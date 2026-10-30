<?php

namespace Database\Factories;

use App\Models\Batch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Batch> */
class BatchFactory extends Factory
{
    public function definition(): array
    {
        return ['code' => fake()->unique()->bothify('B-######'), 'rack' => 'Rak A', 'egg_weight_grams' => '20.000', 'started_on' => now()->subDays(14)->toDateString(), 'estimated_harvest_on' => now()->addDays(7)->toDateString(), 'status' => 'active', 'created_by' => User::factory()->owner()];
    }
}
