<?php

namespace App\Notifications;

use App\Models\Incident;

abstract class IncidentNotification extends AlertNotification
{
    public function __construct(public Incident $incident) {}

    /**
     * Build a payload that chat apps such as Slack show as plain text, with the
     * details as fields for other receivers.
     *
     * @return array{text: string, event: string, monitor: array<string, mixed>, incident: array<string, mixed>}
     */
    protected function webhookPayload(string $event, string $text): array
    {
        $monitor = $this->incident->monitor;

        return [
            'text' => $text,
            'event' => $event,
            'monitor' => [
                'id' => $monitor->id,
                'name' => $monitor->name,
                'url' => $monitor->url,
            ],
            'incident' => [
                'id' => $this->incident->id,
                'started_at' => $this->incident->started_at->toIso8601String(),
                'resolved_at' => $this->incident->resolved_at?->toIso8601String(),
                'cause' => $this->incident->cause,
            ],
        ];
    }
}
