<?php

namespace Database\Factories;

use App\Models\MaintenanceWindow;
use App\Models\Monitor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenanceWindow>
 */
class MaintenanceWindowFactory extends Factory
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
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHours(2),
        ];
    }

    /**
     * Indicate that the window is going on now.
     */
    public function current(): static
    {
        return $this->state(fn (array $attributes) => [
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
        ]);
    }
}
