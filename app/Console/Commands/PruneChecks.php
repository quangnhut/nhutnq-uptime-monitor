<?php

namespace App\Console\Commands;

use App\Models\Monitor;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('checks:prune')]
#[Description('Delete checks that are too old for the status pages')]
class PruneChecks extends Command
{
    /**
     * Status pages show 30 days. The extra day keeps that period complete.
     */
    private const DAYS_TO_KEEP = 31;

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $cutoff = now()->subDays(self::DAYS_TO_KEEP);
        $deleted = 0;

        // One delete per monitor uses the (monitor_id, checked_at) index and stays
        // small, so it never locks many rows at once.
        foreach (Monitor::query()->select('id')->lazyById() as $monitor) {
            $deleted += $monitor->checks()->where('checked_at', '<', $cutoff)->delete();
        }

        $this->info("Deleted {$deleted} old checks.");

        return self::SUCCESS;
    }
}
