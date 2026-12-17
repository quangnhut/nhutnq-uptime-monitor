<?php

namespace App\Notifications;

use App\Models\AlertChannel;
use App\Notifications\Concerns\RetriesDelivery;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/**
 * Asks the owner of an address whether they want to receive alerts.
 *
 * The receiver may be a stranger. Do not add text that users can choose, such as
 * their name or team, because it could be used to send spam.
 */
class ConfirmAlertAddress extends Notification implements ShouldQueueAfterCommit
{
    use RetriesDelivery;

    /**
     * @param  string  $requestedBy  The verified email address of the user who added the channel.
     */
    public function __construct(public string $requestedBy) {}

    /**
     * @return array<int, string>
     */
    public function via(AlertChannel $channel): array
    {
        return ['mail'];
    }

    public function toMail(AlertChannel $channel): MailMessage
    {
        return (new MailMessage)
            ->subject('Confirm that you want to receive alerts')
            ->greeting('Do you want to receive alerts?')
            ->line("{$this->requestedBy} wants to send website alerts to this address.")
            ->action('Review the request', URL::temporarySignedRoute(
                'alert-channels.confirmation',
                now()->addDays(AlertChannel::DAYS_TO_CONFIRM),
                ['alertChannel' => $channel],
            ))
            ->line('If you do not know this person, ignore this email. You will not receive any alerts.');
    }
}
