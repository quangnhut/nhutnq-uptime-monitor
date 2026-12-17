<x-auth-card title="Log in">
    <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
        @csrf
        <x-field label="Email" name="email" type="email" required autocomplete="username" autofocus />
        <x-field label="Password" name="password" type="password" required autocomplete="current-password" />
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="remember" class="accent-emerald-700">
            Remember me
        </label>
        <x-button>Log in</x-button>
    </form>

    <p class="mt-4 text-sm text-slate-600">
        <a href="{{ route('password.request') }}" class="font-medium text-emerald-700 hover:underline">Forgot your password?</a>
    </p>

    <p class="mt-4 text-sm text-slate-600">
        New here? <a href="{{ route('register') }}" class="font-medium text-emerald-700 hover:underline">Create an account</a>
    </p>
</x-auth-card>
