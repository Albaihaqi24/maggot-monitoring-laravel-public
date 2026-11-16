<?php

namespace Database\Factories;

use App\Models\HarvestLog;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Sale>
 */
class SaleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'harvest_log_id' => HarvestLog::factory(),
            'user_id' => User::factory()->owner(),
            'product' => 'maggot', 'buyer_name' => fake()->name(), 'buyer_contact' => '',
            'quantity_kg' => '1.000', 'unit_price' => '12000.00', 'total' => '12000.00',
            'occurred_at' => now(), 'description' => '',
            'request_id' => (string) Str::uuid(), 'payload_hash' => hash('sha256', 'factory'),
        ];
    }
}
