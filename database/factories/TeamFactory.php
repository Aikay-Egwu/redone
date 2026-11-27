<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Team>
 */
class TeamFactory extends Factory
{
    /**
     * Build a team inside a freshly created project.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'name' => fake()->randomElement([
                'Backend & API',
                'Frontend & Mobile',
                'Product Design',
                'QA & Release',
                'Infrastructure',
            ]),
            'description' => fake()->sentence(),
        ];
    }
}
