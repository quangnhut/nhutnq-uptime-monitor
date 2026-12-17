<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class Telegram
{
    /**
     * Telegram refuses messages over 4096 characters.
     */
    private const MAX_LENGTH = 4000;

    /**
     * Send a plain text message to a chat.
     *
     * The bot token is part of the URL, and HTTP client exceptions contain the URL.
     * They are replaced, so the token never reaches the logs or Horizon.
     *
     * @throws TelegramException
     */
    public function send(string $botToken, string $chatId, string $text): void
    {
        try {
            $response = Http::timeout(10)->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                'chat_id' => $chatId,
                'text' => Str::limit($text, self::MAX_LENGTH),
                'link_preview_options' => ['is_disabled' => true],
            ]);
        } catch (ConnectionException) {
            throw new TelegramException('Could not reach Telegram.');
        }

        if ($response->failed()) {
            $reason = $response->json('description') ?? "status {$response->status()}";

            throw new TelegramException("Telegram refused the message: {$reason}");
        }
    }
}
