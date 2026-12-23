<x-auth-card title="Join your team">
    <p class="mb-4 text-sm text-slate-600">Create an account for <strong class="break-all text-slate-900">{{ $invitation->email }}</strong> to join the team that invited you.</p>

    @auth
        <p class="text-sm text-slate-600">You are logged in as {{ auth()->user()->email }}. Log out, then open the link in the email again.</p>
    @else
        @error('email')
            <p class="mb-4 text-sm text-red-700">{{ $message }}</p>
        @enderror

        {{-- Post to the same signed address. --}}
        <form method="POST" action="{{ request()->fullUrl() }}" class="space-y-4">
            @csrf
            <x-field label="Name" name="name" required autofocus autocomplete="name" />
            <x-field label="Password" name="password" type="password" required autocomplete="new-password" />
            <x-field label="Confirm password" name="password_confirmation" type="password" required autocomplete="new-password" />
            <x-button>Create account</x-button>
        </form>
    @endauth
</x-auth-card>
