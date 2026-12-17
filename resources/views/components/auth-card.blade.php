@props(['title'])

<x-layout :title="$title">
    <div class="mx-auto max-w-sm rounded-lg border border-slate-200 bg-white p-6">
        <h1 class="mb-6 text-xl font-semibold">{{ $title }}</h1>

        @if (session('status'))
            <p role="status" class="mb-4 rounded-md bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('status') === 'verification-link-sent' ? 'We sent a new link.' : session('status') }}</p>
        @endif

        {{ $slot }}
    </div>
</x-layout>
