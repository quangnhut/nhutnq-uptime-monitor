<x-layout title="Edit monitor">
    <div class="mx-auto max-w-lg rounded-lg border border-slate-200 bg-white p-6">
        <h1 class="mb-6 text-xl font-semibold">Edit monitor</h1>

        <form method="POST" action="{{ route('monitors.update', $monitor) }}" class="space-y-4">
            @csrf
            @method('PUT')
            @include('monitors._fields')
            <x-button>Save changes</x-button>
        </form>

        <form
            method="POST"
            action="{{ route('monitors.destroy', $monitor) }}"
            class="mt-6 border-t border-slate-200 pt-6"
            onsubmit="return confirm('Delete this monitor and all its check history? This cannot be undone.')"
        >
            @csrf
            @method('DELETE')
            <button type="submit" class="text-sm font-medium text-red-700 hover:underline">Delete monitor</button>
        </form>
    </div>
</x-layout>
