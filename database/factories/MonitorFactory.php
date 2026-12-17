<?php

namespace Database\Factories;

use App\Enums\MonitorStatus;
use App\Models\Monitor;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Monitor>
 */
class MonitorFactory extends Factory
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
            'name' => fake()->domainWord(),
            'url' => 'https://example.com',
            'next_check_at' => now(),
        ];
    }

    /**
     * Indicate that the monitor is up.
     */
    public function up(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => MonitorStatus::Up,
        ]);
    }

    /**
     * Indicate that the monitor is down.
     */
    public function down(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => MonitorStatus::Down,
            'consecutive_failures' => 2,
        ]);
    }

    /**
     * Indicate that the monitor is paused.
     */
    public function paused(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
