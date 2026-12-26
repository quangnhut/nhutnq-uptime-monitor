<?php

namespace App\Notifications;

use App\Models\AlertChannel;
use App\Models\Monitor;
use Illuminate\Notifications\Messages\MailMessage;

class CertificateExpiring extends AlertNotification
{
    public function __construct(public Monitor $monitor) {}

    public function toMail(AlertChannel $channel): MailMessage
    {
        return (new MailMessage)
            ->subject("The certificate of {$this->monitor->name} expires soon")
            ->greeting("The certificate of {$this->monitor->name} expires soon")
            ->line("URL: {$this->monitor->url}")
            ->line("Expires: {$this->expiry()}")
            ->action('View monitor', route('monitors.show', $this->monitor))
            ->line('Renew it before then, or visitors will see a security warning.');
    }

    public function toTelegram(AlertChannel $channel): string
    {
        return implode("\n", [
            "🟠 The certificate of {$this->monitor->name} expires soon",
            $this->monitor->url,
            "Expires: {$this->expiry()}",
        ]);
    }

    /**
     * @return array{text: string, event: string, monitor: array<string, mixed>, certificate: array<string, string>}
     */
    public function toWebhook(AlertChannel $channel): array
    {
        return [
            'text' => $this->toTelegram($channel),
            'event' => 'certificate.expiring',
            'monitor' => [
                'id' => $this->monitor->id,
                'name' => $this->monitor->name,
                'url' => $this->monitor->url,
            ],
            'certificate' => [
                'expires_at' => $this->monitor->certificate_expires_at->toIso8601String(),
            ],
        ];
    }

    private function expiry(): string
    {
        $expiresAt = $this->monitor->certificate_expires_at;
        $days = (int) floor(now()->diffInDays($expiresAt));

        return "{$expiresAt->tz(config('app.display_timezone'))->format('Y-m-d H:i')} UTC+7 (in {$days} ".str('day')->plural($days).')';
    }
}
