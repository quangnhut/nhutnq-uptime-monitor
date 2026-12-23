<x-layout title="Team">
    <h1 class="text-2xl font-semibold">Team</h1>
    <p class="mt-2 text-slate-600">Everyone in the team works with the same monitors, alerts and status pages.</p>

    @if (session('status'))
        <p role="status" class="mt-6 rounded-md bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('status') }}</p>
    @endif

    <ul class="mt-6 divide-y divide-slate-200 rounded-lg border border-slate-200 bg-white">
        @foreach ($members as $member)
            <li class="flex items-center justify-between gap-4 px-4 py-3">
                <div class="min-w-0">
                    <p class="truncate">{{ $member->name }}</p>
                    <p class="truncate text-sm text-slate-600">{{ $member->email }} · {{ $member->pivot->role->name }}</p>
                </div>
                @can('delete', $member->pivot)
                    <form method="POST" action="{{ route('team-members.destroy', $member->pivot->id) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" aria-label="Remove {{ $member->name }}" class="text-sm font-medium text-red-700 hover:underline">Remove</button>
                    </form>
                @endcan
            </li>
        @endforeach

        @foreach ($invitations as $invitation)
            <li class="flex items-center justify-between gap-4 px-4 py-3">
                <div class="min-w-0">
                    <p class="truncate">{{ $invitation->email }}</p>
                    @if ($invitation->isExpired())
                        <p class="text-sm text-amber-800">Expired. To send a new link, cancel this invitation and invite again.</p>
                    @else
                        <p class="text-sm text-slate-600">Invited. The link works for {{ App\Models\TeamInvitation::DAYS_TO_ACCEPT }} days.</p>
                    @endif
                </div>
                <form method="POST" action="{{ route('team-invitations.destroy', $invitation) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" aria-label="Cancel the invitation for {{ $invitation->email }}" class="text-sm font-medium text-red-700 hover:underline">Cancel</button>
                </form>
            </li>
        @endforeach
    </ul>

    <section class="mt-8 max-w-md rounded-lg border border-slate-200 bg-white p-6">
        <h2 class="mb-4 font-semibold">Invite someone</h2>
        <p class="mb-4 text-sm text-slate-600">They create their account from the email. People who already have an account cannot be invited.</p>
        <form method="POST" action="{{ route('team-invitations.store') }}" class="space-y-4">
            @csrf
            <x-field label="Email" name="email" type="email" required maxlength="255" />
            <x-button>Send invitation</x-button>
        </form>
    </section>
</x-layout>
