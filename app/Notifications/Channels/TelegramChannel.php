<?php

namespace App\Notifications\Channels;

use App\Models\AlertChannel;
use App\Notifications\IncidentNotification;
use App\Services\Telegram;

class TelegramChannel
{
    public function __construct(private Telegram $telegram) {}

    public function send(AlertChannel $channel, IncidentNotification $notification): void
    {
        $this->telegram->send(
            $channel->config['bot_token'],
            $channel->config['chat_id'],
            $notification->toTelegram($channel),
        );
    }
}
