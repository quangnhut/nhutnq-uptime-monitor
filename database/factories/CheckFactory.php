<?php

namespace Database\Factories;

use App\Models\Check;
use App\Models\Monitor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Check>
 */
class CheckFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'monitor_id' => Monitor::factory(),
            'is_success' => true,
            'status_code' => 200,
            'response_ms' => fake()->numberBetween(50, 800),
            'checked_at' => now(),
        ];
    }

    /**
     * Indicate that the check failed.
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_success' => false,
            'status_code' => 500,
            'error' => 'Unexpected status code 500',
        ]);
    }
}
