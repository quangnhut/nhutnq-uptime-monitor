<?php

namespace App\Policies;

use App\Enums\TeamRole;
use App\Models\Membership;
use App\Models\User;

class MembershipPolicy
{
    /**
     * Determine whether the user can remove the member from the team. Only owners
     * can, and an owner cannot be removed, so every team keeps its owner.
     */
    public function delete(User $user, Membership $membership): bool
    {
        return $membership->role === TeamRole::Member
            && Membership::query()
                ->where('team_id', $membership->team_id)
                ->where('user_id', $user->id)
                ->where('role', TeamRole::Owner)
                ->exists();
    }
}
