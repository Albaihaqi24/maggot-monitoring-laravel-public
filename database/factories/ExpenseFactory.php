<?php

namespace Database\Factories;

use App\Models\Expense;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'batch_id' => null, 'user_id' => User::factory()->owner(),
            'category' => 'lainnya', 'amount' => '5000.00', 'occurred_at' => now(), 'description' => 'Biaya operasional',
            'request_id' => (string) Str::uuid(), 'payload_hash' => hash('sha256', 'factory'),
        ];
    }
}
