<?php

namespace App\Notifications;

use App\Enums\AlertChannelType;
use App\Models\AlertChannel;
use App\Models\Incident;
use App\Notifications\Channels\TelegramChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Queued only after the database transaction commits, so an alert is never sent
 * for an incident that was rolled back.
 */
abstract class IncidentNotification extends Notification implements ShouldQueueAfterCommit
{
    use Queueable;

    public int $tries = 5;

    /**
     * Drop the alert when its monitor was deleted before it could be sent.
     */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public Incident $incident) {}

    abstract public function toMail(AlertChannel $channel): MailMessage;

    abstract public function toTelegram(AlertChannel $channel): string;

    /**
     * Get the seconds to wait before each retry.
     *
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [10, 60, 300, 900];
    }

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

    /**
     * Use a separate queue, so slow mail servers or Telegram never delay checks.
     *
     * @return array<string, string>
     */
    public function viaQueues(): array
    {
        return [
            'mail' => 'alerts',
            TelegramChannel::class => 'alerts',
        ];
    }
}
