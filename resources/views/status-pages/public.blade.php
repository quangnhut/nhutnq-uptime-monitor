@php
    $labels = [
        'up' => ['Up', 'bg-emerald-100 text-emerald-800'],
        'down' => ['Down', 'bg-red-100 text-red-800'],
        'pending' => ['No data yet', 'bg-slate-100 text-slate-700'],
        'paused' => ['Paused', 'bg-slate-100 text-slate-700'],
    ];
    [$headline, $headlineClasses] = match ($report['overall']) {
        'up' => ['Everything is up', 'bg-emerald-700 text-white'],
        'down' => ['Something is down', 'bg-red-700 text-white'],
        default => ['No data yet', 'bg-slate-200 text-slate-800'],
    };
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta http-equiv="refresh" content="60">
        <title>{{ $title }}</title>
        @fonts
        @vite(['resources/css/app.css'])
    </head>
    <body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
        <main class="mx-auto max-w-3xl px-4 py-12">
            <h1 class="text-2xl font-semibold">{{ $title }}</h1>
            <p class="mt-6 rounded-lg px-4 py-4 text-lg font-medium {{ $headlineClasses }}">{{ $headline }}</p>

            @if ($report['monitors'])
                <ul class="mt-6 divide-y divide-slate-200 rounded-lg border border-slate-200 bg-white">
                    @foreach ($report['monitors'] as $monitor)
                        <li class="px-4 py-4">
                            <div class="flex items-center justify-between gap-4">
                                <h2 class="truncate font-medium">{{ $monitor['name'] }}</h2>
                                <span class="shrink-0 rounded-full px-3 py-1 text-xs font-medium {{ $labels[$monitor['status']][1] }}">{{ $labels[$monitor['status']][0] }}</span>
                            </div>
                            <dl class="mt-3 grid grid-cols-3 gap-4 text-sm">
                                @foreach ($monitor['uptime'] as $period => $percentage)
                                    <div>
                                        <dt class="text-slate-600">Last {{ $period }}</dt>
                                        <dd class="font-medium tabular-nums">{{ $percentage ?? 'No data' }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </li>
                    @endforeach
                </ul>
            @endif

            <h2 class="mt-10 text-lg font-semibold">Recent incidents</h2>
            @if ($report['incidents'])
                <ul class="mt-4 space-y-3">
                    @foreach ($report['incidents'] as $incident)
                        <li class="rounded-lg border border-slate-200 bg-white px-4 py-3">
                            <p class="font-medium">{{ $incident['monitor'] }} {{ $incident['duration'] ? 'was down for '.$incident['duration'] : 'is down' }}</p>
                            <p class="text-sm text-slate-600">Started {{ $incident['started_at'] }} UTC+7</p>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="mt-4 text-slate-600">No incidents in the last 30 days.</p>
            @endif

            <p class="mt-10 text-sm text-slate-600">Updated {{ $report['updated_at'] }} UTC+7. This page refreshes every minute.</p>
        </main>
    </body>
</html>
