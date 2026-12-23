<x-layout title="Monitors">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-semibold">Monitors</h1>
        <a href="{{ route('monitors.create') }}" class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-800">Add monitor</a>
    </div>

    @if (session('status'))
        <p role="status" class="mt-6 rounded-md bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('status') }}</p>
    @endif

    @if ($monitors->isEmpty())
        <p class="mt-6 text-slate-600">You have no monitors yet. Add one to start checking a website.</p>
    @else
        <div data-live-monitors data-team-id="{{ $team->id }}" data-reverb="{{ json_encode(config('reverb.browser')) }}">
            <p data-live-indicator class="mt-6 text-sm text-slate-600">Connecting...</p>
            <ul class="mt-2 divide-y divide-slate-200 rounded-lg border border-slate-200 bg-white">
                @foreach ($monitors as $monitor)
                    <li class="flex items-center gap-4 px-4 py-3">
                        <x-status-badge :monitor="$monitor" />
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('monitors.show', $monitor) }}" class="block truncate font-medium hover:underline">{{ $monitor->name }}</a>
                            <p class="truncate text-sm text-slate-600">{{ $monitor->url }}</p>
                        </div>
                        <span class="hidden text-sm text-slate-600 sm:block">{{ App\Http\Requests\MonitorRequest::INTERVALS[$monitor->interval_seconds] ?? "Every {$monitor->interval_seconds} seconds" }}</span>
                        <a href="{{ route('monitors.edit', $monitor) }}" aria-label="Edit {{ $monitor->name }}" class="text-sm font-medium text-emerald-700 hover:underline">Edit</a>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="mt-6">{{ $monitors->links() }}</div>
    @endif
</x-layout>
