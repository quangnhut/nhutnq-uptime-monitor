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
            ->chunkById(500, function (Collection $monitors) use ($thisMinute) {
                foreach ($monitors as $monitor) {
                    $monitor->update([
                        'next_check_at' => $thisMinute->copy()->addSeconds($monitor->interval_seconds),
                    ]);

                    CheckMonitor::dispatch($monitor->id);
                }
            });

        return self::SUCCESS;
    }
}
