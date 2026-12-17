<x-auth-card title="Confirm your password">
    <form method="POST" action="{{ route('password.confirm.store') }}" class="space-y-4">
        @csrf
        <p class="text-sm text-slate-600">Please enter your password again to continue.</p>
        <x-field label="Password" name="password" type="password" required autofocus autocomplete="current-password" />
        <x-button>Confirm</x-button>
    </form>
</x-auth-card>
