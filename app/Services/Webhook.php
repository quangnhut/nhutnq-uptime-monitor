<?php

namespace App\Services;

use App\Monitoring\BlockedAddressException;
use App\Monitoring\LimitResponseSize;
use App\Monitoring\OnlyPublicHosts;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class Webhook
{
    /**
     * Post a JSON payload to a webhook URL.
     *
     * Webhook URLs often contain a secret, such as Slack's, and HTTP client exceptions
     * contain the URL. They are replaced, so the URL never reaches the logs or Horizon.
     *
     * @param  array<string, mixed>  $payload
     *
     * @throws WebhookException
     */
    public function send(string $url, array $payload): void
    {
        try {
            $response = Http::timeout(10)
                ->withoutRedirecting()
                ->withMiddleware(app(OnlyPublicHosts::class))
                ->withMiddleware(new LimitResponseSize)
                ->post($url, $payload);
        } catch (ConnectionException) {
            throw new WebhookException('Could not reach the webhook.');
        } catch (BlockedAddressException) {
            throw new WebhookException('The webhook URL must point to a public website.');
        }

        if (! $response->successful()) {
            throw new WebhookException("The webhook refused the message: status {$response->status()}");
        }
    }
}
