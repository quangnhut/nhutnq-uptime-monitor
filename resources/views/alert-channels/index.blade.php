<x-layout title="Alerts">
    <h1 class="text-2xl font-semibold">Alerts</h1>
    <p class="mt-2 text-slate-600">These addresses get an email when a monitor goes down and when it recovers.</p>

    @if (session('status'))
        <p role="status" class="mt-6 rounded-md bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('status') }}</p>
    @endif

    @if ($channels->isEmpty())
        <p class="mt-6 rounded-md bg-amber-50 p-3 text-sm text-amber-800">Nobody receives alerts. Add an address below.</p>
    @else
        <ul class="mt-6 divide-y divide-slate-200 rounded-lg border border-slate-200 bg-white">
            @foreach ($channels as $channel)
                <li class="flex items-center justify-between gap-4 px-4 py-3">
                    <span class="truncate">{{ $channel->config['email'] }}</span>
                    <form method="POST" action="{{ route('alert-channels.destroy', $channel) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" aria-label="Remove {{ $channel->config['email'] }}" class="text-sm font-medium text-red-700 hover:underline">Remove</button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif

    <form method="POST" action="{{ route('alert-channels.store') }}" class="mt-6 max-w-sm space-y-4">
        @csrf
        <x-field label="Email" name="email" type="email" required maxlength="255" />
        <x-button>Add address</x-button>
    </form>
</x-layout>
