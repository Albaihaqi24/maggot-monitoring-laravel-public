<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Task> */
class TaskFactory extends Factory
{
    public function definition(): array
    {
        return ['title' => 'Bersihkan rak', 'kind' => 'cleaning', 'assigned_to' => User::factory()->active(), 'created_by' => User::factory()->owner(), 'due_at' => now()->addHour(), 'status' => 'pending'];
    }
}
