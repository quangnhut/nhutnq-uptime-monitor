<?php

use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('teams.{team}', function (User $user, Team $team) {
    return $team->users()->whereKey($user)->exists();
});
