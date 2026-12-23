<?php

namespace App\Notifications\Concerns;

use App\Notifications\Channels\TelegramChannel;
use App\Notifications\Channels\WebhookChannel;
use Illuminate\Bus\Queueable;

/**
 * Sends a notification from the "alerts" queue, with retries. The separate queue
 * keeps slow mail servers, Telegram or webhooks from delaying checks.
 */
trait RetriesDelivery
{
    use Queueable;

    public int $tries = 5;

    /**
     * Drop the message when its subject was deleted before it could be sent.
     */
    public bool $deleteWhenMissingModels = true;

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
     * @return array<string, string>
     */
    public function viaQueues(): array
    {
        return [
            'mail' => 'alerts',
            TelegramChannel::class => 'alerts',
            WebhookChannel::class => 'alerts',
        ];
    }
}
