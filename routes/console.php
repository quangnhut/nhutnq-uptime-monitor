<?php

use App\Console\Commands\DispatchCertificateChecks;
use App\Console\Commands\DispatchDueChecks;
use App\Console\Commands\PruneChecks;
use Illuminate\Support\Facades\Schedule;

// No withoutOverlapping(): a run that is killed, such as during a deploy, would leave
// its lock behind and stop all checks until it expires. Overlapping runs are safe.
Schedule::command(DispatchDueChecks::class)->everyMinute();

Schedule::command(PruneChecks::class)->dailyAt('16:00')->withoutOverlapping(60);

Schedule::command(DispatchCertificateChecks::class)->dailyAt('16:40');
