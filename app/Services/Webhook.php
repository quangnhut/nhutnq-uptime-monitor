<?php

namespace App\Services;

use App\Monitoring\BlockedAddressException;
use App\Monitoring\LimitResponseSize;
use App\Monitoring\OnlyPublicHosts;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Signs messages as the Standard Webhooks specification describes, so receivers
 * can verify them with its libraries: https://www.standardwebhooks.com
 */
class Webhook
{
    private const SECRET_PREFIX = 'whsec_';

    /**
     * Create a secret for signing a webhook's messages.
     */
    public static function generateSecret(): string
    {
        return self::SECRET_PREFIX.base64_encode(random_bytes(32));
    }

    /**
     * Post a JSON payload to a webhook URL, signed when there is a secret.
     *
     * Webhook URLs often contain a secret, such as Slack's, and HTTP client exceptions
     * contain the URL. They are replaced, so the URL never reaches the logs or Horizon.
     *
     * @param  string  $messageId  The same for every attempt, so receivers can skip repeats.
     * @param  array<string, mixed>  $payload
     *
     * @throws WebhookException
     */
    public function send(string $url, string $messageId, array $payload, ?string $secret): void
    {
        // Encode once: the signature covers these exact bytes.
        $body = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $timestamp = (string) now()->timestamp;
        $headers = ['webhook-id' => $messageId, 'webhook-timestamp' => $timestamp];

        if ($secret !== null) {
            $headers['webhook-signature'] = $this->signature($secret, "{$messageId}.{$timestamp}.{$body}");
        }

        try {
            $response = Http::timeout(10)
                ->withoutRedirecting()
                ->withMiddleware(app(OnlyPublicHosts::class))
                ->withMiddleware(new LimitResponseSize)
                ->withHeaders($headers)
                ->withBody($body, 'application/json')
                ->post($url);
        } catch (ConnectionException) {
            throw new WebhookException('Could not reach the webhook.');
        } catch (BlockedAddressException) {
            throw new WebhookException('The webhook URL must point to a public website.');
        }

        if (! $response->successful()) {
            throw new WebhookException("The webhook refused the message: status {$response->status()}");
        }
    }

    private function signature(string $secret, string $content): string
    {
        $key = base64_decode(substr($secret, strlen(self::SECRET_PREFIX)), true);

        return 'v1,'.base64_encode(hash_hmac('sha256', $content, $key, true));
    }
}
