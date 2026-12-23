<?php

namespace App\Jobs;

use App\Enums\MonitorStatus;
use App\Events\MonitorStatusChanged;
use App\Models\Monitor;
use App\Monitoring\BlockedAddressException;
use App\Monitoring\LimitResponseSize;
use App\Monitoring\OnlyPublicHosts;
use App\Monitoring\ResponseText;
use App\Notifications\MonitorDown;
use App\Notifications\MonitorRecovered;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class CheckMonitor implements ShouldQueue
{
    use Queueable;

    /**
     * How many failures in a row mean the website is down.
     */
    private const FAILURES_BEFORE_DOWN = 2;

    /**
     * Create a new job instance.
     */
    public function __construct(public int $monitorId) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $monitor = Monitor::find($this->monitorId);

        if (! $monitor?->is_active) {
            return;
        }

        // Send the request before the transaction, so a slow website never holds a lock.
        $result = $this->sendRequest($monitor);

        DB::transaction(function () use ($result) {
            // Load the monitor again: it may have changed during the request.
            $monitor = Monitor::lockForUpdate()->find($this->monitorId);

            if (! $monitor?->is_active) {
                return;
            }

            $monitor->checks()->create($result);

            if ($result['is_success']) {
                $this->recordSuccess($monitor);
            } else {
                $this->recordFailure($monitor, $result['error']);
            }

            if ($monitor->wasChanged('status')) {
                MonitorStatusChanged::dispatch($monitor->team_id, $monitor->id);
            }
        });
    }

    /**
     * Request the monitor's URL and describe the result as check attributes.
     *
     * @return array{is_success: bool, status_code: int|null, response_ms: int, error: string|null}
     */
    private function sendRequest(Monitor $monitor): array
    {
        $statusCode = null;
        $error = null;
        $startedAt = hrtime(true);

        try {
            $response = Http::timeout($monitor->timeout_seconds)
                ->withMiddleware(app(OnlyPublicHosts::class))
                ->withMiddleware(new LimitResponseSize)
                ->get($monitor->url);
            $statusCode = $response->status();

            if ($statusCode !== $monitor->expected_status) {
                $error = "Expected status {$monitor->expected_status}, got {$statusCode}";
            } elseif ($monitor->keyword !== null) {
                $error = $this->findKeyword($response, $monitor->keyword);
            }
        } catch (ConnectionException|BlockedAddressException $exception) {
            $error = $exception->getMessage();
        } catch (RequestException $exception) {
            // The website sent an error status, then the connection broke. The exception
            // message contains part of the body, which may not be valid text.
            $statusCode = $exception->response->status();
            $error = "Got status {$statusCode}, but the response was cut off";
        }

        return [
            'is_success' => $error === null,
            'status_code' => $statusCode,
            'response_ms' => intdiv(hrtime(true) - $startedAt, 1_000_000),
            'error' => $error,
        ];
    }

    /**
     * Get the error when the page does not contain the keyword.
     */
    private function findKeyword(Response $response, string $keyword): ?string
    {
        $text = (new ResponseText)->of($response);

        if ($text === null) {
            return 'The page is compressed in a way that cannot be searched for the keyword';
        }

        return Str::contains($text, $keyword, ignoreCase: true) ? null : "The page does not contain \"{$keyword}\"";
    }

    private function recordSuccess(Monitor $monitor): void
    {
        $monitor->update([
            'status' => MonitorStatus::Up,
            'consecutive_failures' => 0,
        ]);

        if ($incident = $monitor->openIncident) {
            $incident->update(['resolved_at' => now()]);
            Notification::send($monitor->team->alertChannels()->confirmed()->get(), new MonitorRecovered($incident));
        }
    }

    private function recordFailure(Monitor $monitor, string $error): void
    {
        $failures = $monitor->consecutive_failures + 1;
        $isDown = $failures >= self::FAILURES_BEFORE_DOWN;

        $monitor->update([
            'status' => $isDown ? MonitorStatus::Down : $monitor->status,
            'consecutive_failures' => $failures,
        ]);

        // No incident, and so no alert, during maintenance. If the website still fails
        // afterwards, the next failure opens the incident.
        if ($isDown && ! $monitor->openIncident && ! $monitor->maintenanceWindows()->current()->exists()) {
            $incident = $monitor->incidents()->create(['started_at' => now(), 'cause' => $error]);
            Notification::send($monitor->team->alertChannels()->confirmed()->get(), new MonitorDown($incident));
        }
    }
}
