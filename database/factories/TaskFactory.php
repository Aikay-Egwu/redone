<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    /**
     * Build a random task, keeping `completed_at` consistent with `status`.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $status = fake()->randomElement(['todo', 'in_progress', 'review', 'done']);

        return [
            'created_by' => User::factory(),
            'project_id' => Project::factory(),
            'team_id' => null,
            'title' => fake()->sentence(4),
            'notes' => fake()->boolean(70) ? fake()->paragraph() : null,
            'priority' => fake()->randomElement(['low', 'medium', 'high', 'urgent']),
            'status' => $status,
            'expected_date' => fake()->dateTimeBetween('now', '+3 weeks'),
            'reminder_at' => fake()->boolean(40) ? fake()->dateTimeBetween('now', '+1 week') : null,
            'completed_at' => $status === 'done' ? now()->subHours(fake()->numberBetween(1, 48)) : null,
            'recurrence_rule' => null,
            'recurrence_parent_id' => null,
        ];
    }

    /**
     * Task that is not attached to any project or team.
     */
    public function personal(): static
    {
        return $this->state(fn () => [
            'project_id' => null,
            'team_id' => null,
        ]);
    }

    /**
     * Urgent task that is already in progress.
     */
    public function urgent(): static
    {
        return $this->state(fn () => [
            'priority' => 'urgent',
            'status' => 'in_progress',
        ]);
    }

    /**
     * Task that repeats once it is completed.
     */
    public function recurring(string $rule = 'FREQ=WEEKLY'): static
    {
        return $this->state(fn () => [
            'recurrence_rule' => $rule,
        ]);
    }

    /**
     * Task that is finished and carries a completion timestamp.
     */
    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => 'done',
            'completed_at' => now()->subDay(),
        ]);
    }
}
