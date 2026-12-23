<?php

namespace App\Policies;

use App\Models\TeamInvitation;
use App\Models\User;

class TeamInvitationPolicy
{
    /**
     * Determine whether the user can cancel the invitation.
     */
    public function delete(User $user, TeamInvitation $teamInvitation): bool
    {
        return $teamInvitation->team->users()->whereKey($user)->exists();
    }
}
