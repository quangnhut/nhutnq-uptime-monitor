<?php

namespace App\Services;

use App\Enums\MonitorStatus;
use App\Models\Check;
use App\Models\Incident;
use App\Models\Monitor;
use App\Models\StatusPage;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Builds the data for a public status page.
 *
 * Everything in the report is public, so it leaves out URLs and the causes of
 * incidents, which can reveal internal details.
 *
 * @phpstan-type Report array{overall: string, updated_at: string, monitors: array<int, array<string, mixed>>, incidents: array<int, array<string, string|null>>}
 */
class StatusReport
{
    /**
     * Fresh for 30 seconds. Until 60 seconds, visitors get the old report while a
     * new one is built, so many visitors do not all run the queries.
     */
    private const CACHE_SECONDS = [30, 60];

    private const MAX_INCIDENTS = 10;

    /**
     * Get the report from the cache. It holds only arrays and strings, because
     * the cache is configured not to restore objects.
     *
     * @return Report
     */
    public function for(StatusPage $statusPage): array
    {
        return Cache::flexible($this->key($statusPage), self::CACHE_SECONDS, fn () => $this->build($statusPage));
    }

    public function forget(StatusPage $statusPage): void
    {
        Cache::forget($this->key($statusPage));
    }

    private function key(StatusPage $statusPage): string
    {
        return "status-report:{$statusPage->id}";
    }

    /**
     * @return Report
     */
    private function build(StatusPage $statusPage): array
    {
        $monitors = $statusPage->monitors()->get();
        $uptime = $this->uptime($monitors);

        return [
            'overall' => $this->overall($monitors),
            'updated_at' => now()->tz(config('app.display_timezone'))->format('Y-m-d H:i:s'),
            'monitors' => $monitors->map(fn (Monitor $monitor) => [
                'name' => $monitor->name,
                'status' => $this->status($monitor),
                'uptime' => $uptime[$monitor->id] ?? ['24 hours' => null, '7 days' => null, '30 days' => null],
            ])->all(),
            'incidents' => $this->incidents($monitors),
        ];
    }

    private function status(Monitor $monitor): string
    {
        return $monitor->is_active ? $monitor->status->value : 'paused';
    }

    /**
     * @param  Collection<int, Monitor>  $monitors
     */
    private function overall(Collection $monitors): string
    {
        $statuses = $monitors->map($this->status(...));

        return match (true) {
            $statuses->contains(MonitorStatus::Down->value) => MonitorStatus::Down->value,
            $statuses->contains(MonitorStatus::Up->value) => MonitorStatus::Up->value,
            default => MonitorStatus::Pending->value,
        };
    }

    /**
     * Get the share of successful checks per monitor, in one query. A monitor
     * without checks in the last 30 days is left out.
     *
     * @param  Collection<int, Monitor>  $monitors
     * @return array<int, array<string, string|null>>
     */
    public function uptime(Collection $monitors): array
    {
        $day = now()->subDay();
        $week = now()->subDays(7);

        return Check::query()
            ->whereIn('monitor_id', $monitors->modelKeys())
            ->where('checked_at', '>=', now()->subDays(30))
            ->groupBy('monitor_id')
            ->select('monitor_id')
            ->selectRaw('count(*) as total_month, count(*) filter (where is_success) as up_month')
            ->selectRaw('count(*) filter (where checked_at >= ?) as total_week', [$week])
            ->selectRaw('count(*) filter (where checked_at >= ? and is_success) as up_week', [$week])
            ->selectRaw('count(*) filter (where checked_at >= ?) as total_day', [$day])
            ->selectRaw('count(*) filter (where checked_at >= ? and is_success) as up_day', [$day])
            ->toBase()
            ->get()
            ->mapWithKeys(fn (object $row) => [$row->monitor_id => [
                '24 hours' => $this->percentage($row->up_day, $row->total_day),
                '7 days' => $this->percentage($row->up_week, $row->total_week),
                '30 days' => $this->percentage($row->up_month, $row->total_month),
            ]])
            ->all();
    }

    /**
     * Round down, so a monitor with any failure never shows 100%.
     */
    private function percentage(int $up, int $total): ?string
    {
        if ($total === 0) {
            return null;
        }

        return $up === $total ? '100%' : sprintf('%.2f%%', intdiv($up * 10000, $total) / 100);
    }

    /**
     * @param  Collection<int, Monitor>  $monitors
     * @return array<int, array<string, string|null>>
     */
    private function incidents(Collection $monitors): array
    {
        $names = $monitors->pluck('name', 'id');

        return Incident::query()
            ->whereIn('monitor_id', $monitors->modelKeys())
            ->where(fn ($query) => $query->whereNull('resolved_at')->orWhere('started_at', '>=', now()->subDays(30)))
            ->latest('started_at')
            ->limit(self::MAX_INCIDENTS)
            ->get()
            ->map(fn (Incident $incident) => [
                'monitor' => $names[$incident->monitor_id],
                'started_at' => $incident->started_at->tz(config('app.display_timezone'))->format('Y-m-d H:i'),
                'duration' => $incident->duration(),
            ])
            ->all();
    }
}
