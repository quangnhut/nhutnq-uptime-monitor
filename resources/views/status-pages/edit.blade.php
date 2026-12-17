<x-layout title="Edit status page">
    <div class="mx-auto max-w-lg rounded-lg border border-slate-200 bg-white p-6">
        <h1 class="mb-6 text-xl font-semibold">Edit status page</h1>

        <form method="POST" action="{{ route('status-pages.update', $statusPage) }}" class="space-y-4">
            @csrf
            @method('PUT')
            @include('status-pages._fields')
            <x-button>Save changes</x-button>
        </form>

        <form
            method="POST"
            action="{{ route('status-pages.destroy', $statusPage) }}"
            class="mt-6 border-t border-slate-200 pt-6"
            onsubmit="return confirm('Delete this status page? Its public link will stop working.')"
        >
            @csrf
            @method('DELETE')
            <button type="submit" class="text-sm font-medium text-red-700 hover:underline">Delete status page</button>
        </form>
    </div>
</x-layout>
