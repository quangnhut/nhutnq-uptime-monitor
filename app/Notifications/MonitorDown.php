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
            ->line("Since: {$this->incident->started_at->format('Y-m-d H:i')} UTC")
            ->line("Reason: {$this->incident->cause}")
            ->action('View monitors', route('monitors.index'))
            ->line('We will email you again when it recovers.');
    }
}
