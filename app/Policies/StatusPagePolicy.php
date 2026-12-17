<?php

namespace App\Policies;

use App\Models\StatusPage;
use App\Models\User;

class StatusPagePolicy
{
    /**
     * Determine whether the user can update the status page.
     */
    public function update(User $user, StatusPage $statusPage): bool
    {
        return $statusPage->team->users()->whereKey($user)->exists();
    }

    /**
     * Determine whether the user can delete the status page.
     */
    public function delete(User $user, StatusPage $statusPage): bool
    {
        return $statusPage->team->users()->whereKey($user)->exists();
    }
}
