<?php

namespace App\Policies;

use App\Models\Monitor;
use App\Models\User;

class MonitorPolicy
{
    /**
     * Determine whether the user can view the monitor.
     */
    public function view(User $user, Monitor $monitor): bool
    {
        return $monitor->team->users()->whereKey($user)->exists();
    }

    /**
     * Determine whether the user can update the monitor.
     */
    public function update(User $user, Monitor $monitor): bool
    {
        return $monitor->team->users()->whereKey($user)->exists();
    }

    /**
     * Determine whether the user can delete the monitor.
     */
    public function delete(User $user, Monitor $monitor): bool
    {
        return $monitor->team->users()->whereKey($user)->exists();
    }
}
