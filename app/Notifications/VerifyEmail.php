<?php

namespace App\Notifications;

use App\Notifications\Concerns\RetriesDelivery;
use Illuminate\Auth\Notifications\VerifyEmail as BaseVerifyEmail;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;

/**
 * Queued, so a broken mail server cannot make registration fail.
 */
class VerifyEmail extends BaseVerifyEmail implements ShouldQueueAfterCommit
{
    use RetriesDelivery;
}
