<x-layout title="Account">
    <h1 class="text-2xl font-semibold">Account</h1>

    @if (session('status') === 'profile-information-updated')
        <p role="status" class="mt-6 rounded-md bg-emerald-50 p-3 text-sm text-emerald-800">Account saved.</p>
    @elseif (session('status') === 'password-updated')
        <p role="status" class="mt-6 rounded-md bg-emerald-50 p-3 text-sm text-emerald-800">Password changed. Your other sessions are logged out.</p>
    @endif

    @unless (auth()->user()->hasVerifiedEmail())
        <p class="mt-6 rounded-md bg-amber-50 p-3 text-sm text-amber-800">We sent a link to <strong class="break-all">{{ auth()->user()->email }}</strong>. Open it to use the app again.</p>
    @endunless

    <div class="mt-8 grid gap-6 md:grid-cols-2">
        <section class="rounded-lg border border-slate-200 bg-white p-6">
            <h2 class="mb-4 font-semibold">Name and email</h2>
            <form method="POST" action="{{ route('user-profile-information.update') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <x-field label="Name" name="name" :value="auth()->user()->name" bag="updateProfileInformation" required maxlength="255" autocomplete="name" />
                <x-field label="Email" name="email" type="email" :value="auth()->user()->email" bag="updateProfileInformation" required maxlength="255" autocomplete="email" />
                <x-field label="Current password, to change your email" name="current_password" id="profile_current_password" type="password" bag="updateProfileInformation" autocomplete="current-password" />
                <p class="text-sm text-slate-600">After you change your email, we send a link to the new address. Open it to keep using the app. Alerts keep going to the addresses on the Alerts page.</p>
                <x-button>Save</x-button>
            </form>
        </section>

        <section class="rounded-lg border border-slate-200 bg-white p-6">
            <h2 class="mb-4 font-semibold">Password</h2>
            <form method="POST" action="{{ route('user-password.update') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <x-field label="Current password" name="current_password" type="password" bag="updatePassword" required autocomplete="current-password" />
                <x-field label="New password" name="password" type="password" bag="updatePassword" required autocomplete="new-password" />
                <x-field label="New password again" name="password_confirmation" type="password" bag="updatePassword" required autocomplete="new-password" />
                <p class="text-sm text-slate-600">Changing your password logs you out everywhere else.</p>
                <x-button>Change password</x-button>
            </form>
        </section>
    </div>
</x-layout>
