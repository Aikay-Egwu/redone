<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\TaskStep;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskStep>
 */
class TaskStepFactory extends Factory
{
    /**
     * Build a checklist step for a newly created task.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'task_id' => Task::factory(),
            'title' => fake()->sentence(3),
            'is_completed' => fake()->boolean(45),
            'sort_order' => fake()->numberBetween(0, 10),
        ];
    }
}
