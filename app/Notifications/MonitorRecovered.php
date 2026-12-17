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

        return (new MailMessage)
            ->success()
            ->subject("{$monitor->name} is up again")
            ->greeting("{$monitor->name} is up again")
            ->line("URL: {$monitor->url}")
            ->line("It was down for {$this->duration()}.")
            ->action('View monitors', route('monitors.index'));
    }

    public function toTelegram(AlertChannel $channel): string
    {
        $monitor = $this->incident->monitor;

        return implode("\n", [
            "🟢 {$monitor->name} is up again",
            $monitor->url,
            "It was down for {$this->duration()}.",
        ]);
    }

    private function duration(): string
    {
        return $this->incident->started_at->diffForHumans(
            $this->incident->resolved_at,
            ['syntax' => CarbonInterface::DIFF_ABSOLUTE, 'parts' => 2],
        );
    }
}
