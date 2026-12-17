<x-layout title="Add status page">
    <div class="mx-auto max-w-lg rounded-lg border border-slate-200 bg-white p-6">
        <h1 class="mb-6 text-xl font-semibold">Add status page</h1>

        <form method="POST" action="{{ route('status-pages.store') }}" class="space-y-4">
            @csrf
            @include('status-pages._fields')
            <x-button>Add status page</x-button>
        </form>
    </div>
</x-layout>
