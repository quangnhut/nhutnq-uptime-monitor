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
                <a href="{{ url('/') }}" class="font-semibold">{{ config('app.name') }}</a>

                @auth
                    <form method="POST" action="{{ route('logout') }}" class="flex items-center gap-4 text-sm">
                        @csrf
                        <span class="max-w-48 truncate text-slate-600">{{ auth()->user()->name }}</span>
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
