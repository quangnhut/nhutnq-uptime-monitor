<?php

namespace App\Console\Commands;

use App\Jobs\CheckMonitor;
use App\Models\Monitor;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

#[Signature('monitors:dispatch-checks')]
#[Description('Queue a check for every active monitor that is due')]
class DispatchDueChecks extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $now = now();
        // Count from the start of the minute. Counting from 12:00:01 would make a
        // 60 second monitor due at 12:01:01, so the 12:01:00 run would skip it.
        $thisMinute = $now->copy()->startOfMinute();

        Monitor::query()
            ->where('is_active', true)
            ->where('next_check_at', '<=', $now)
            ->chunkById(500, function (Collection $monitors) use ($now, $thisMinute) {
                foreach ($monitors as $monitor) {
                    // Claim the monitor in one query. If another run was faster, the
                    // monitor is no longer due and nothing is updated, so overlapping
                    // runs never queue the same check twice.
                    $claimed = Monitor::query()
                        ->whereKey($monitor->id)
                        ->where('is_active', true)
                        ->where('next_check_at', '<=', $now)
                        ->update(['next_check_at' => $thisMinute->copy()->addSeconds($monitor->interval_seconds)]);

                    if ($claimed) {
                        CheckMonitor::dispatch($monitor->id);
                    }
                }
            });

        return self::SUCCESS;
    }
}
