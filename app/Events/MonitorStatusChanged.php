<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Tells the team's open dashboards to refresh.
 *
 * It holds only IDs and no model, so it still works when the monitor is deleted
 * before the broadcast is sent.
 */
class MonitorStatusChanged implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(private int $teamId, public int $monitorId) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel("teams.{$this->teamId}");
    }
}
