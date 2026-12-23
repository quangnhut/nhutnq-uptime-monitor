<?php

namespace App\Notifications;

use App\Enums\AlertChannelType;
use App\Models\AlertChannel;
use App\Notifications\Channels\TelegramChannel;
use App\Notifications\Channels\WebhookChannel;
use App\Notifications\Concerns\RetriesDelivery;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * A message about a monitor, sent to every kind of alert channel.
 *
 * Queued only after the database transaction commits, so an alert is never sent
 * for a change that was rolled back.
 */
abstract class AlertNotification extends Notification implements ShouldQueueAfterCommit
{
    use RetriesDelivery;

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
}
