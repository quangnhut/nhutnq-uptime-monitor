<?php

namespace App\Http\Controllers;

use App\Actions\Fortify\CreateNewUser;
use App\Models\TeamInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Public pages for an invited person, who has no account yet. The signed link
 * proves that they can read the mailbox.
 */
class TeamInvitationAcceptanceController extends Controller
{
    /**
     * Only ask. Mail scanners open links by themselves, which is not consent.
     */
    public function show(TeamInvitation $teamInvitation): View
    {
        return view('team-invitations.acceptance', ['invitation' => $teamInvitation]);
    }

    public function store(Request $request, TeamInvitation $teamInvitation, CreateNewUser $createNewUser): RedirectResponse
    {
        $user = $createNewUser->create([
            ...$request->only('name', 'password', 'password_confirmation'),
            'email' => $teamInvitation->email,
        ], $teamInvitation);

        Auth::login($user);
        $request->session()->regenerate();

        return to_route('monitors.index');
    }
}
