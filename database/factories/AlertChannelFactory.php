<?php

namespace Database\Factories;

use App\Enums\AlertChannelType;
use App\Models\AlertChannel;
use App\Models\Team;
use App\Services\Webhook;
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
            'confirmed_at' => now(),
        ];
    }

    /**
     * Indicate that the owner has not agreed to receive alerts yet.
     */
    public function unconfirmed(): static
    {
        return $this->state(fn (array $attributes) => [
            'confirmed_at' => null,
        ]);
    }

    /**
     * Indicate that alerts are sent to a Telegram chat.
     */
    public function telegram(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => AlertChannelType::Telegram,
            'config' => ['bot_token' => '123456:'.str_repeat('a', 35), 'chat_id' => '-1001234'],
        ]);
    }

    /**
     * Indicate that alerts are posted to a webhook.
     */
    public function webhook(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => AlertChannelType::Webhook,
            'config' => [
                'webhook_url' => 'https://hooks.example.com/services/T000/B000/'.fake()->unique()->lexify('????????????'),
                'signing_secret' => Webhook::generateSecret(),
            ],
        ]);
    }
}
