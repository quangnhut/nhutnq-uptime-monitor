<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail as BaseVerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;

/**
 * Queued, so a broken mail server cannot make registration fail.
 */
class VerifyEmail extends BaseVerifyEmail implements ShouldQueueAfterCommit
{
    use Queueable;

    public int $tries = 5;

    /**
     * Drop the email when the account was deleted before it could be sent.
     */
    public bool $deleteWhenMissingModels = true;

    /**
     * Get the seconds to wait before each retry.
     *
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [10, 60, 300, 900];
    }

    /**
     * @return array<string, string>
     */
    public function viaQueues(): array
    {
        return ['mail' => 'alerts'];
    }
}
