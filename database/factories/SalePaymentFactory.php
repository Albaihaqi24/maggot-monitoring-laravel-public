<?php

namespace Database\Factories;

use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SalePayment>
 */
class SalePaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sale_id' => Sale::factory(), 'user_id' => User::factory()->owner(),
            'amount' => '1000.00', 'method' => 'cash', 'occurred_at' => now(), 'description' => '',
            'request_id' => (string) Str::uuid(), 'payload_hash' => hash('sha256', 'factory'),
        ];
    }
}
