<?php

namespace Database\Factories;

use App\Models\StatusPage;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StatusPage>
 */
class StatusPageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'slug' => fake()->unique()->slug(2),
            'title' => fake()->company().' status',
        ];
    }
}
