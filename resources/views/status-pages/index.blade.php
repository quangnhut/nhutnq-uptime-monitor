<x-layout title="Status pages">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-semibold">Status pages</h1>
        <a href="{{ route('status-pages.create') }}" class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-800">Add status page</a>
    </div>

    @if (session('status'))
        <p role="status" class="mt-6 rounded-md bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('status') }}</p>
    @endif

    @if ($statusPages->isEmpty())
        <p class="mt-6 text-slate-600">You have no status pages yet. Add one to show your customers whether your websites are up.</p>
    @else
        <ul class="mt-6 divide-y divide-slate-200 rounded-lg border border-slate-200 bg-white">
            @foreach ($statusPages as $statusPage)
                <li class="flex items-center gap-4 px-4 py-3">
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium">{{ $statusPage->title }}</p>
                        <a href="{{ route('status-pages.public', $statusPage->slug) }}" class="block truncate text-sm text-emerald-700 hover:underline">{{ route('status-pages.public', $statusPage->slug) }}</a>
                    </div>
                    <span class="hidden text-sm text-slate-600 sm:block">{{ $statusPage->monitors_count }} {{ Str::plural('monitor', $statusPage->monitors_count) }}</span>
                    <a href="{{ route('status-pages.edit', $statusPage) }}" aria-label="Edit {{ $statusPage->title }}" class="text-sm font-medium text-emerald-700 hover:underline">Edit</a>
                </li>
            @endforeach
        </ul>
    @endif
</x-layout>
