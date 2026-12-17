<?php

namespace App\Notifications;

use App\Enums\AlertChannelType;
use App\Models\AlertChannel;
use App\Models\Incident;
use App\Notifications\Channels\TelegramChannel;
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
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(AlertChannel $channel): array
    {
        return match ($channel->type) {
            AlertChannelType::Email => ['mail'],
            AlertChannelType::Telegram => [TelegramChannel::class],
        };
    }
}
