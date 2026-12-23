<?php

namespace App\Http\Controllers;

use App\Http\Requests\TeamInvitationRequest;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Notifications\InviteToTeam;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TeamInvitationController extends Controller
{
    public function store(TeamInvitationRequest $request): RedirectResponse
    {
        $team = $request->user()->currentTeam();
        $email = $request->validated('email');

        $this->limitInvitations($team, $email);

        $invitation = $team->invitations()->create(['email' => $email]);
        $invitation->notify(new InviteToTeam($request->user()->email));

        return to_route('team-members.index')->with('status', 'Invitation sent.');
    }

    public function destroy(TeamInvitation $teamInvitation): RedirectResponse
    {
        $teamInvitation->delete();

        return to_route('team-members.index')->with('status', 'Invitation canceled.');
    }

    /**
     * Strangers must not be flooded, not even by canceling and inviting them repeatedly.
     *
     * @throws ValidationException
     */
    private function limitInvitations(Team $team, string $email): void
    {
        $limits = [
            'team-invitation:address:'.sha1(Str::lower($email)) => 3,
            "team-invitation:team:{$team->id}" => 20,
        ];

        foreach ($limits as $key => $maxPerDay) {
            if (RateLimiter::tooManyAttempts($key, $maxPerDay)) {
                throw ValidationException::withMessages(['email' => 'Too many invitations today. Try again tomorrow.']);
            }
        }

        foreach (array_keys($limits) as $key) {
            RateLimiter::hit($key, decaySeconds: 86400);
        }
    }
}
