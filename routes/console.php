<?php

use App\Console\Commands\DispatchDueChecks;
use App\Console\Commands\PruneChecks;
use Illuminate\Support\Facades\Schedule;

// The overlap lock expires after 5 minutes. By default it lasts 24 hours, so a
// run that is killed halfway would stop all checks for a day.
Schedule::command(DispatchDueChecks::class)->everyMinute()->withoutOverlapping(5);

Schedule::command(PruneChecks::class)->dailyAt('03:00')->withoutOverlapping(60);
