<?php

namespace App\Console\Commands;

use App\Jobs\CheckCertificate;
use App\Models\Monitor;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('monitors:check-certificates')]
#[Description('Queue a certificate check for every active https monitor')]
class DispatchCertificateChecks extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $monitors = Monitor::query()
            ->select('id')
            ->where('is_active', true)
            ->whereLike('url', 'https://%', caseSensitive: false)
            ->lazyById();

        foreach ($monitors as $monitor) {
            CheckCertificate::dispatch($monitor->id);
        }

        return self::SUCCESS;
    }
}
