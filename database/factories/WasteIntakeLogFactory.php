<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\WasteIntakeLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WasteIntakeLog> */
class WasteIntakeLogFactory extends Factory
{
    public function definition(): array
    {
        return ['type' => 'Sayuran', 'weight_kg' => '100.000', 'user_id' => User::factory()->active(), 'occurred_at' => now()->subDay()];
    }
}
