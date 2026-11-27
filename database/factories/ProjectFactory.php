<?php

namespace Database\Factories;

use App\Models\Organisation;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /**
     * Build a random project with a coherent start/end date pair.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startDate = fake()->dateTimeBetween('-2 weeks', '+1 week');

        return [
            'organisation_id' => Organisation::factory(),
            'created_by' => User::factory(),
            'name' => fake()->words(3, true),
            'description' => fake()->paragraph(),
            'start_date' => $startDate,
            'end_date' => fake()->dateTimeBetween($startDate, '+3 months'),
            'status' => fake()->randomElement(['planning', 'active', 'on_hold', 'completed']),
        ];
    }

    /**
     * Project owned by a single user instead of an organisation.
     */
    public function standalone(): static
    {
        return $this->state(fn () => [
            'organisation_id' => null,
        ]);
    }
}
