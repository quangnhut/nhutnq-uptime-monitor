<?php

namespace App\Policies;

use App\Models\AlertChannel;
use App\Models\User;

class AlertChannelPolicy
{
    /**
     * Determine whether the user can delete the alert channel.
     */
    public function delete(User $user, AlertChannel $alertChannel): bool
    {
        return $alertChannel->team->users()->whereKey($user)->exists();
    }
}
