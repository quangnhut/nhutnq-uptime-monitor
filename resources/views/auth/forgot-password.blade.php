<x-auth-card title="Reset your password">
    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <p class="text-sm text-slate-600">Enter your email and we will send you a link to choose a new password.</p>
        <x-field label="Email" name="email" type="email" required autocomplete="username" autofocus />
        <x-button>Send reset link</x-button>
    </form>

    <p class="mt-4 text-sm text-slate-600">
        <a href="{{ route('login') }}" class="font-medium text-emerald-700 hover:underline">Back to log in</a>
    </p>
</x-auth-card>
