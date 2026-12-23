@props(['title'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} - {{ config('app.name') }}</title>
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-3">
                <div class="flex items-center gap-6">
                    <a href="{{ url('/') }}" class="font-semibold">{{ config('app.name') }}</a>

                    @if (auth()->user()?->hasVerifiedEmail())
                        <nav class="flex gap-4 text-sm">
                            @foreach (['monitors' => 'Monitors', 'alert-channels' => 'Alerts', 'status-pages' => 'Status pages', 'team-members' => 'Team'] as $section => $label)
                                <a
                                    href="{{ route("{$section}.index") }}"
                                    @if (request()->routeIs("{$section}.*")) aria-current="page" @endif
                                    class="text-slate-600 hover:text-slate-900 aria-[current=page]:font-medium aria-[current=page]:text-slate-900"
                                >{{ $label }}</a>
                            @endforeach
                        </nav>
                    @endif
                </div>

                @auth
                    <form method="POST" action="{{ route('logout') }}" class="flex items-center gap-4 text-sm">
                        @csrf
                        <a
                            href="{{ route('account.edit') }}"
                            @if (request()->routeIs('account.*')) aria-current="page" @endif
                            class="max-w-48 truncate text-slate-600 hover:text-slate-900 aria-[current=page]:font-medium aria-[current=page]:text-slate-900"
                        >{{ auth()->user()->name }}</a>
                        <button type="submit" class="font-medium text-emerald-700 hover:underline">Log out</button>
                    </form>
                @endauth
            </div>
        </header>

        <main class="mx-auto max-w-5xl px-4 py-10">
            {{ $slot }}
        </main>
    </body>
</html>
