<?php

namespace App\Http\Controllers;

use App\Models\Membership;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TeamMemberController extends Controller
{
    public function index(Request $request): View
    {
        $team = $request->user()->currentTeam();

        return view('team-members.index', [
            'members' => $team->users()->orderBy('team_user.id')->get(),
            'invitations' => $team->invitations()->orderBy('id')->get(),
        ]);
    }

    /**
     * Invited members have no other team, so they get one of their own and can
     * keep using their account.
     */
    public function destroy(Membership $membership): RedirectResponse
    {
        DB::transaction(function () use ($membership) {
            $membership->delete();
            Team::createFor(User::findOrFail($membership->user_id));
        });

        return to_route('team-members.index')->with('status', 'Member removed.');
    }
}
