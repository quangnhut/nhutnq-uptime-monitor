<?php

namespace App\Jobs;

use App\Models\Monitor;
use App\Monitoring\BlockedAddressException;
use App\Monitoring\CertificateException;
use App\Monitoring\CertificateReader;
use App\Notifications\CertificateExpiring;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class CheckCertificate implements ShouldQueue
{
    use Queueable;

    /**
     * How many days before a certificate expires the team is warned, once.
     */
    public const DAYS_BEFORE_ALERT = 14;

    /**
     * Create a new job instance.
     */
    public function __construct(public int $monitorId) {}

    /**
     * Execute the job.
     */
    public function handle(CertificateReader $reader): void
    {
        $monitor = Monitor::find($this->monitorId);

        if (! $monitor?->is_active || ! str_starts_with(strtolower($monitor->url), 'https://')) {
            return;
        }

        try {
            $expiresAt = $reader->expiresAt($monitor->url, $monitor->timeout_seconds);
        } catch (CertificateException|BlockedAddressException) {
            // Regular checks report websites that cannot be reached.
            return;
        }

        DB::transaction(function () use ($monitor, $expiresAt) {
            $url = $monitor->url;
            // Load the monitor again: it may have changed during the request.
            $monitor = Monitor::lockForUpdate()->find($this->monitorId);

            if (! $monitor?->is_active || $monitor->url !== $url) {
                return;
            }

            $this->record($monitor, $expiresAt);
        });
    }

    private function record(Monitor $monitor, CarbonImmutable $expiresAt): void
    {
        $monitor->certificate_expires_at = $expiresAt;

        if ($monitor->isDirty('certificate_expires_at')) {
            $monitor->certificate_alerted_at = null;
        }

        // Expired certificates make regular checks fail, which sends a down alert.
        $shouldAlert = ! $monitor->certificate_alerted_at
            && $expiresAt->isFuture()
            && $expiresAt->lte(now()->addDays(self::DAYS_BEFORE_ALERT));

        if ($shouldAlert) {
            $monitor->certificate_alerted_at = now();
        }

        $monitor->save();

        if ($shouldAlert) {
            Notification::send($monitor->team->alertChannels()->confirmed()->get(), new CertificateExpiring($monitor));
        }
    }
}
