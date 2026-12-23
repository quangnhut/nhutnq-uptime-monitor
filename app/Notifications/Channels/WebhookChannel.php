<?php

namespace App\Notifications\Channels;

use App\Models\AlertChannel;
use App\Notifications\IncidentNotification;
use App\Services\Webhook;

class WebhookChannel
{
    public function __construct(private Webhook $webhook) {}

    /**
     * The notification's ID is kept when the queue retries it.
     */
    public function send(AlertChannel $channel, IncidentNotification $notification): void
    {
        $this->webhook->send(
            $channel->config['webhook_url'],
            $notification->id,
            $notification->toWebhook($channel),
            // Webhooks added before signing have no secret.
            $channel->config['signing_secret'] ?? null,
        );
    }
}
