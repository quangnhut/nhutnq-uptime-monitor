<x-auth-card title="Create an account">
    <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
        @csrf
        <x-field label="Name" name="name" required autofocus autocomplete="name" />
        <x-field label="Email" name="email" type="email" required autocomplete="username" />
        <x-field label="Password" name="password" type="password" required autocomplete="new-password" />
        <x-field label="Confirm password" name="password_confirmation" type="password" required autocomplete="new-password" />
        <x-button>Create account</x-button>
    </form>

    <p class="mt-4 text-sm text-slate-600">
        Already have an account? <a href="{{ route('login') }}" class="font-medium text-emerald-700 hover:underline">Log in</a>
    </p>
</x-auth-card>
