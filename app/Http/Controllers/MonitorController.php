<?php

namespace App\Http\Controllers;

use App\Http\Requests\MonitorRequest;
use App\Jobs\CheckCertificate;
use App\Models\Monitor;
use App\Services\StatusReport;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MonitorController extends Controller
{
    public function index(Request $request): View
    {
        $team = $request->user()->currentTeam();

        return view('monitors.index', [
            'team' => $team,
            'monitors' => $team->monitors()->orderBy('name')->orderBy('id')->paginate(25),
        ]);
    }

    public function create(): View
    {
        return view('monitors.create', ['monitor' => new Monitor]);
    }

    public function store(MonitorRequest $request): RedirectResponse
    {
        $monitor = $request->user()->currentTeam()->monitors()->create($request->validated());
        CheckCertificate::dispatch($monitor->id);

        return to_route('monitors.index')->with('status', 'Monitor added.');
    }

    public function show(Monitor $monitor, StatusReport $report): View
    {
        return view('monitors.show', [
            'monitor' => $monitor,
            'uptime' => $report->uptime($monitor->newCollection([$monitor]))[$monitor->id]
                ?? ['24 hours' => null, '7 days' => null, '30 days' => null],
            'hours' => $this->hourlyResponseTimes($monitor),
            'incidents' => $monitor->incidents()->latest('started_at')->limit(10)->get(),
            'maintenanceWindows' => $monitor->maintenanceWindows()->notEnded()->orderBy('starts_at')->get(),
            'checks' => $monitor->checks()->latest('checked_at')->latest('id')->paginate(25),
        ]);
    }

    public function edit(Monitor $monitor): View
    {
        return view('monitors.edit', ['monitor' => $monitor]);
    }

    public function update(MonitorRequest $request, Monitor $monitor): RedirectResponse
    {
        // Check again right away, so a new URL or shorter interval takes effect now.
        $monitor->fill([...$request->validated(), 'next_check_at' => now()]);
        $isNewUrl = $monitor->isDirty('url');

        if ($isNewUrl) {
            // The certificate of the old URL says nothing about the new one.
            $monitor->fill(['certificate_expires_at' => null, 'certificate_alerted_at' => null]);
        }

        $monitor->save();

        if ($isNewUrl) {
            CheckCertificate::dispatch($monitor->id);
        }

        return to_route('monitors.index')->with('status', 'Monitor saved.');
    }

    public function destroy(Monitor $monitor): RedirectResponse
    {
        $monitor->delete();

        return to_route('monitors.index')->with('status', 'Monitor deleted.');
    }

    /**
     * Summarize the checks of the last 24 hours, one entry per hour including the
     * current one. Hours without checks have a count of zero.
     *
     * @return list<array{hour: CarbonImmutable, average_ms: int|null, total: int, failed: int}>
     */
    private function hourlyResponseTimes(Monitor $monitor): array
    {
        $start = now()->toImmutable()->startOfHour()->subHours(23);

        $rows = $monitor->checks()
            ->where('checked_at', '>=', $start)
            ->groupByRaw("date_trunc('hour', checked_at)")
            ->selectRaw("date_trunc('hour', checked_at) as hour, avg(response_ms) as average_ms")
            ->selectRaw('count(*) as total, count(*) filter (where not is_success) as failed')
            ->toBase()
            ->get()
            ->keyBy(fn (object $row) => CarbonImmutable::parse($row->hour)->timestamp);

        return array_map(function (int $offset) use ($start, $rows) {
            $hour = $start->addHours($offset);
            $row = $rows[$hour->timestamp] ?? null;

            return [
                'hour' => $hour->tz(config('app.display_timezone')),
                'average_ms' => isset($row->average_ms) ? (int) round($row->average_ms) : null,
                'total' => $row->total ?? 0,
                'failed' => $row->failed ?? 0,
            ];
        }, range(0, 23));
    }
}
