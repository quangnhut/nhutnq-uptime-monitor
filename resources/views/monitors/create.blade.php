<x-layout title="Add monitor">
    <div class="mx-auto max-w-lg rounded-lg border border-slate-200 bg-white p-6">
        <h1 class="mb-6 text-xl font-semibold">Add monitor</h1>

        <form method="POST" action="{{ route('monitors.store') }}" class="space-y-4">
            @csrf
            @include('monitors._fields')
            <x-button>Add monitor</x-button>
        </form>
    </div>
</x-layout>
