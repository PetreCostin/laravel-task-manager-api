<?php

namespace Database\Factories;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'status' => TaskStatus::Todo,
            'priority' => fake()->randomElement(TaskPriority::cases()),
            'due_date' => fake()->dateTimeBetween('+1 day', '+1 month'),
        ];
    }

    public function done(): static
    {
        return $this->state(['status' => TaskStatus::Done]);
    }

    public function overdue(): static
    {
        return $this->state(['due_date' => now()->subDays(3), 'status' => TaskStatus::Todo]);
    }
}
