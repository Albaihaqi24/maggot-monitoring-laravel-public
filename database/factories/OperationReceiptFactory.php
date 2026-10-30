<?php

namespace Database\Factories;

use App\Models\OperationReceipt;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<OperationReceipt> */
class OperationReceiptFactory extends Factory
{
    public function definition(): array
    {
        return ['id' => (string) Str::uuid(), 'user_id' => User::factory()->active(), 'kind' => 'waste', 'payload_hash' => hash('sha256', 'test'), 'record_id' => 1];
    }
}
