<?php

namespace App\Http\Controllers;

use App\Models\AlertChannel;
use Illuminate\View\View;

/**
 * Public pages for the owner of an alert address, who may not have an account.
 * The signed link proves that they can read the mailbox.
 */
class AlertChannelConfirmationController extends Controller
{
    /**
     * Only ask. Mail scanners open links by themselves, which is not consent.
     */
    public function show(AlertChannel $alertChannel): View
    {
        return view('alert-channels.confirmation', ['channel' => $alertChannel]);
    }

    public function store(AlertChannel $alertChannel): View
    {
        if (! $alertChannel->confirmed_at) {
            $alertChannel->update(['confirmed_at' => now()]);
        }

        return view('alert-channels.confirmation', ['channel' => $alertChannel]);
    }
}
