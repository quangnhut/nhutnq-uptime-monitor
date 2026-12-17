<x-auth-card title="Check your email">
    <div class="space-y-4 text-sm text-slate-600">
        <p>We sent a link to <strong class="break-all text-slate-900">{{ auth()->user()->email }}</strong>. Open it to start using your account. It works for 60 minutes.</p>

        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-button>Send a new link</x-button>
        </form>

        <p>Is this address wrong? Log out and register again with the right one.</p>
    </div>
</x-auth-card>
