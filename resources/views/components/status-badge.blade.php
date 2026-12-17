@props(['monitor'])

@php
    [$label, $classes] = match (true) {
        ! $monitor->is_active => ['Paused', 'bg-slate-100 text-slate-700'],
        $monitor->status === App\Enums\MonitorStatus::Up => ['Up', 'bg-emerald-100 text-emerald-800'],
        $monitor->status === App\Enums\MonitorStatus::Down => ['Down', 'bg-red-100 text-red-800'],
        default => ['Pending', 'bg-amber-100 text-amber-800'],
    };
@endphp

<span data-monitor-status="{{ $monitor->id }}" class="inline-block w-20 shrink-0 rounded-full px-2 py-1 text-center text-xs font-medium {{ $classes }}">{{ $label }}</span>
