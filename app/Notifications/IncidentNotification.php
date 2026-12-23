<?php

namespace App\Notifications;

use App\Enums\AlertChannelType;
use App\Models\AlertChannel;
use App\Models\Incident;
use App\Notifications\Channels\TelegramChannel;
use App\Notifications\Channels\WebhookChannel;
use App\Notifications\Concerns\RetriesDelivery;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Queued only after the database transaction commits, so an alert is never sent
 * for an incident that was rolled back.
 */
abstract class IncidentNotification extends Notification implements ShouldQueueAfterCommit
{
    use RetriesDelivery;

    public function __construct(public Incident $incident) {}

    abstract public function toMail(AlertChannel $channel): MailMessage;

    abstract public function toTelegram(AlertChannel $channel): string;

    /**
     * @return array<string, mixed>
     */
    abstract public function toWebhook(AlertChannel $channel): array;

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(AlertChannel $channel): array
    {
        return match ($channel->type) {
            AlertChannelType::Email => ['mail'],
            AlertChannelType::Telegram => [TelegramChannel::class],
            AlertChannelType::Webhook => [WebhookChannel::class],
        };
    }

    /**
     * Build a payload that chat apps such as Slack show as plain text, with the
     * details as fields for other receivers.
     *
     * @return array{text: string, event: string, monitor: array<string, mixed>, incident: array<string, mixed>}
     */
    protected function webhookPayload(string $event, string $text): array
    {
        $monitor = $this->incident->monitor;

        return [
            'text' => $text,
            'event' => $event,
            'monitor' => [
                'id' => $monitor->id,
                'name' => $monitor->name,
                'url' => $monitor->url,
            ],
            'incident' => [
                'id' => $this->incident->id,
                'started_at' => $this->incident->started_at->toIso8601String(),
                'resolved_at' => $this->incident->resolved_at?->toIso8601String(),
                'cause' => $this->incident->cause,
            ],
        ];
    }
}
