<?php

namespace App\Notifications;

use App\Models\AlertChannel;
use Illuminate\Notifications\Messages\MailMessage;

class MonitorDown extends IncidentNotification
{
    public function toMail(AlertChannel $channel): MailMessage
    {
        $monitor = $this->incident->monitor;

        return (new MailMessage)
            ->error()
            ->subject("{$monitor->name} is down")
            ->greeting("{$monitor->name} is down")
            ->line("URL: {$monitor->url}")
            ->line("Since: {$this->incident->started_at->tz(config('app.display_timezone'))->format('Y-m-d H:i')} UTC+7")
            ->line("Reason: {$this->incident->cause}")
            ->action('View monitors', route('monitors.index'))
            ->line('We will email you again when it recovers.');
    }

    public function toTelegram(AlertChannel $channel): string
    {
        $monitor = $this->incident->monitor;

        return implode("\n", [
            "🔴 {$monitor->name} is down",
            $monitor->url,
            "Since: {$this->incident->started_at->tz(config('app.display_timezone'))->format('Y-m-d H:i')} UTC+7",
            "Reason: {$this->incident->cause}",
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function toWebhook(AlertChannel $channel): array
    {
        return $this->webhookPayload('monitor.down', $this->toTelegram($channel));
    }
}
