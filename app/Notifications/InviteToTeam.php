<?php

namespace App\Notifications;

use App\Models\TeamInvitation;
use App\Notifications\Concerns\RetriesDelivery;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/**
 * Invites someone without an account to create one and join a team.
 *
 * The receiver may be a stranger. Do not add text that users can choose, such as
 * their name or team, because it could be used to send spam.
 */
class InviteToTeam extends Notification implements ShouldQueueAfterCommit
{
    use RetriesDelivery;

    /**
     * @param  string  $invitedBy  The verified email address of the user who sent the invitation.
     */
    public function __construct(public string $invitedBy) {}

    /**
     * @return array<int, string>
     */
    public function via(TeamInvitation $invitation): array
    {
        return ['mail'];
    }

    public function toMail(TeamInvitation $invitation): MailMessage
    {
        return (new MailMessage)
            ->subject('You are invited to '.config('app.name'))
            ->greeting('Do you want to join a team?')
            ->line("{$this->invitedBy} invited you to monitor websites with their team on ".config('app.name').'.')
            ->action('Create your account', URL::temporarySignedRoute(
                'team-invitations.acceptance',
                now()->addDays(TeamInvitation::DAYS_TO_ACCEPT),
                ['teamInvitation' => $invitation],
            ))
            ->line('If you do not know this person, ignore this email.');
    }
}
