<?php

namespace Database\Factories;

use App\Models\IssueReport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<IssueReport> */
class IssueReportFactory extends Factory
{
    public function definition(): array
    {
        return ['batch_id' => null, 'user_id' => User::factory()->active(), 'severity' => 'medium', 'description' => 'Periksa ventilasi', 'status' => 'open', 'occurred_at' => now()];
    }
}
