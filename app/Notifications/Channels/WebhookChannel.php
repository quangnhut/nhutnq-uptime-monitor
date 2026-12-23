<?php

namespace App\Notifications\Channels;

use App\Models\AlertChannel;
use App\Notifications\IncidentNotification;
use App\Services\Webhook;

class WebhookChannel
{
    public function __construct(private Webhook $webhook) {}

    public function send(AlertChannel $channel, IncidentNotification $notification): void
    {
        $this->webhook->send($channel->config['webhook_url'], $notification->toWebhook($channel));
    }
}
