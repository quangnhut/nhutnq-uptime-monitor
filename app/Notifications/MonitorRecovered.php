<?php

namespace App\Notifications;

use App\Models\AlertChannel;
use Carbon\CarbonInterface;
use Illuminate\Notifications\Messages\MailMessage;

class MonitorRecovered extends IncidentNotification
{
    public function toMail(AlertChannel $channel): MailMessage
    {
        $monitor = $this->incident->monitor;
        $duration = $this->incident->started_at->diffForHumans(
            $this->incident->resolved_at,
            ['syntax' => CarbonInterface::DIFF_ABSOLUTE, 'parts' => 2],
        );

        return (new MailMessage)
            ->success()
            ->subject("{$monitor->name} is up again")
            ->greeting("{$monitor->name} is up again")
            ->line("URL: {$monitor->url}")
            ->line("It was down for {$duration}.")
            ->action('View monitors', route('monitors.index'));
    }
}
