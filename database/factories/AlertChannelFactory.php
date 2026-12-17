<?php

namespace Database\Factories;

use App\Enums\AlertChannelType;
use App\Models\AlertChannel;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AlertChannel>
 */
class AlertChannelFactory extends Factory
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
            'type' => AlertChannelType::Email,
            'config' => ['email' => fake()->unique()->safeEmail()],
        ];
    }
}
