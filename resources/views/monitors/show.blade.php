@php
    $slowestMs = max(array_column($hours, 'average_ms') ?: [0]);
    // Round the top of the scale up to a whole 100 ms, so the axis label is a clean number.
    $scaleMs = max(100, (int) ceil($slowestMs / 100) * 100);
    $hourLabel = fn (array $hour) => $hour['total'] === 0
        ? 'No checks'
        : "{$hour['average_ms']} ms, {$hour['failed']} of {$hour['total']} failed";
@endphp

<x-layout :title="$monitor->name">
    <a href="{{ route('monitors.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">All monitors</a>

    <div class="mt-4 flex items-start justify-between gap-4">
        <div class="min-w-0">
            <div data-live-monitors data-team-id="{{ $monitor->team_id }}" data-reverb="{{ json_encode(config('reverb.browser')) }}" class="flex items-center gap-3">
                <h1 class="truncate text-2xl font-semibold">{{ $monitor->name }}</h1>
                <x-status-badge :monitor="$monitor" />
                <span data-live-indicator class="sr-only"></span>
            </div>
            <p class="mt-1 truncate text-sm text-slate-600">{{ $monitor->url }}</p>
            <p class="text-sm text-slate-600">{{ App\Http\Requests\MonitorRequest::INTERVALS[$monitor->interval_seconds] ?? "Every {$monitor->interval_seconds} seconds" }}, expects status {{ $monitor->expected_status }}@if ($monitor->keyword) and the text “{{ $monitor->keyword }}”@endif</p>
            @if ($monitor->certificate_expires_at)
                <p @class([
                    'text-sm',
                    'text-amber-800' => $monitor->certificate_expires_at->lte(now()->addDays(App\Jobs\CheckCertificate::DAYS_BEFORE_ALERT)),
                    'text-slate-600' => $monitor->certificate_expires_at->gt(now()->addDays(App\Jobs\CheckCertificate::DAYS_BEFORE_ALERT)),
                ])>Certificate expires {{ $monitor->certificate_expires_at->tz(config('app.display_timezone'))->format('Y-m-d H:i') }} UTC+7</p>
            @endif
        </div>
        <a href="{{ route('monitors.edit', $monitor) }}" class="shrink-0 rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-50">Edit</a>
    </div>

    @if (session('status'))
        <p role="status" class="mt-6 rounded-md bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('status') }}</p>
    @endif

    @if ($currentWindow = $maintenanceWindows->first(fn ($window) => $window->starts_at->isPast()))
        <p class="mt-6 rounded-md bg-amber-50 p-3 text-sm text-amber-800">In maintenance until {{ $currentWindow->ends_at->tz(config('app.display_timezone'))->format('Y-m-d H:i') }} UTC+7. Checks continue, but no alerts are sent.</p>
    @endif

    <section class="mt-8">
        <h2 class="text-lg font-semibold">Uptime</h2>
        <dl class="mt-3 grid grid-cols-3 gap-4 rounded-lg border border-slate-200 bg-white p-4">
            @foreach ($uptime as $period => $percentage)
                <div>
                    <dt class="text-sm text-slate-600">Last {{ $period }}</dt>
                    <dd class="text-xl font-medium">{{ $percentage ?? 'No data' }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    <section class="mt-8">
        <h2 class="text-lg font-semibold">Response time, last 24 hours</h2>
        <div class="mt-3 rounded-lg border border-slate-200 bg-white p-4">
            <div class="flex gap-2">
                <div class="flex h-40 flex-col justify-between text-right text-xs text-slate-500 tabular-nums" aria-hidden="true">
                    <span>{{ $scaleMs }} ms</span>
                    <span>0</span>
                </div>
                <div class="flex-1">
                    <div role="img" aria-label="Average response time per hour. The table below lists every hour." class="flex h-40 items-end gap-0.5 border-b border-t border-slate-200">
                        @foreach ($hours as $hour)
                            <div title="{{ $hour['hour']->format('H:i') }}: {{ $hourLabel($hour) }}" class="flex h-full flex-1 items-end justify-center hover:bg-slate-100">
                                @if ($hour['average_ms'] !== null)
                                    <div class="w-full max-w-6 rounded-t-sm bg-emerald-600" style="height: {{ max(1, round($hour['average_ms'] / $scaleMs * 100, 1)) }}%"></div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-1 flex gap-0.5" aria-hidden="true">
                        @foreach ($hours as $hour)
                            <div class="flex flex-1 justify-center">
                                <div class="h-1.5 w-full max-w-6 rounded-full {{ $hour['failed'] > 0 ? 'bg-red-600' : '' }}"></div>
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-1 flex gap-0.5 text-xs text-slate-500 tabular-nums" aria-hidden="true">
                        @foreach ($hours as $hour)
                            <div class="flex flex-1 justify-center whitespace-nowrap">
                                @if ($loop->index % 6 === 0)
                                    {{ $hour['hour']->format('H:i') }}
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <p class="mt-3 flex items-center gap-2 text-xs text-slate-600">
                <span class="inline-block h-1.5 w-4 rounded-full bg-red-600"></span> Hour with failed checks. Times are UTC+7.
            </p>

            <details class="mt-3 text-sm">
                <summary class="cursor-pointer font-medium text-emerald-700">Show as table</summary>
                <table class="mt-2 w-full text-left">
                    <thead class="text-slate-600">
                        <tr><th class="py-1 font-medium">Hour</th><th class="py-1 font-medium">Average</th><th class="py-1 font-medium">Failed checks</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 tabular-nums">
                        @foreach ($hours as $hour)
                            <tr>
                                <td class="py-1">{{ $hour['hour']->format('H:i') }}</td>
                                @if ($hour['total'] === 0)
                                    <td class="py-1 text-slate-600" colspan="2">No checks</td>
                                @else
                                    <td class="py-1">{{ $hour['average_ms'] !== null ? "{$hour['average_ms']} ms" : 'No response' }}</td>
                                    <td class="py-1">{{ $hour['failed'] }} of {{ $hour['total'] }} failed</td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </details>
        </div>
    </section>

    <section class="mt-8">
        <h2 class="text-lg font-semibold">Maintenance</h2>
        <p class="mt-1 text-sm text-slate-600">During maintenance, checks continue but a failure sends no alert. If the website still fails afterwards, you get the alert then.</p>

        @if ($maintenanceWindows->isNotEmpty())
            <ul class="mt-3 divide-y divide-slate-200 rounded-lg border border-slate-200 bg-white">
                @foreach ($maintenanceWindows as $window)
                    <li class="flex items-center justify-between gap-4 px-4 py-3">
                        <p class="tabular-nums">{{ $window->starts_at->tz(config('app.display_timezone'))->format('Y-m-d H:i') }} to {{ $window->ends_at->tz(config('app.display_timezone'))->format('Y-m-d H:i') }} UTC+7</p>
                        <form method="POST" action="{{ route('monitors.maintenance-windows.destroy', [$monitor, $window]) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-sm font-medium text-red-700 hover:underline">Remove</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif

        <form method="POST" action="{{ route('monitors.maintenance-windows.store', $monitor) }}" class="mt-3 flex flex-wrap items-end gap-4 rounded-lg border border-slate-200 bg-white p-4">
            @csrf
            <x-field label="Start (UTC+7)" name="starts_at" type="datetime-local" required />
            <x-field label="End (UTC+7)" name="ends_at" type="datetime-local" required />
            <div><x-button>Schedule maintenance</x-button></div>
        </form>
    </section>

    <section class="mt-8">
        <h2 class="text-lg font-semibold">Incidents</h2>
        @if ($incidents->isEmpty())
            <p class="mt-3 text-slate-600">No incidents yet.</p>
        @else
            <ul class="mt-3 divide-y divide-slate-200 rounded-lg border border-slate-200 bg-white">
                @foreach ($incidents as $incident)
                    <li class="px-4 py-3">
                        <p class="font-medium">
                            @if ($incident->resolved_at)
                                Down for {{ $incident->duration() }}
                            @else
                                <span class="text-red-700">Ongoing</span>
                            @endif
                            <span class="font-normal text-slate-600">since {{ $incident->started_at->tz(config('app.display_timezone'))->format('Y-m-d H:i') }} UTC+7</span>
                        </p>
                        @if ($incident->cause)
                            <p class="mt-1 break-words text-sm text-slate-600">{{ $incident->cause }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="mt-8">
        <h2 class="text-lg font-semibold">Recent checks</h2>
        @if ($checks->isEmpty())
            <p class="mt-3 text-slate-600">No checks yet.</p>
        @else
            <div class="mt-3 overflow-x-auto rounded-lg border border-slate-200 bg-white">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 text-slate-600">
                        <tr>
                            <th class="px-4 py-2 font-medium">Time (UTC+7)</th>
                            <th class="px-4 py-2 font-medium">Result</th>
                            <th class="px-4 py-2 font-medium">Status</th>
                            <th class="px-4 py-2 font-medium">Response time</th>
                            <th class="px-4 py-2 font-medium">Error</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($checks as $check)
                            <tr>
                                <td class="whitespace-nowrap px-4 py-2 tabular-nums">{{ $check->checked_at->tz(config('app.display_timezone'))->format('Y-m-d H:i:s') }}</td>
                                <td class="px-4 py-2">
                                    <span class="inline-flex items-center gap-2">
                                        <span class="size-2 rounded-full {{ $check->is_success ? 'bg-emerald-600' : 'bg-red-600' }}"></span>
                                        {{ $check->is_success ? 'Up' : 'Failed' }}
                                    </span>
                                </td>
                                <td class="px-4 py-2 tabular-nums">{{ $check->status_code ?? '-' }}</td>
                                <td class="whitespace-nowrap px-4 py-2 tabular-nums">{{ $check->response_ms !== null ? "{$check->response_ms} ms" : '-' }}</td>
                                <td class="max-w-xs truncate px-4 py-2 text-slate-600" title="{{ $check->error }}">{{ $check->error }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $checks->links() }}</div>
        @endif
    </section>
</x-layout>
