<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Smart Hospital') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&family=inter:400,500,600&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="h-full font-sans antialiased bg-canvas text-ink-900">
        <div class="min-h-screen flex flex-col justify-center px-4 py-10 sm:px-6 lg:px-8">
            <div class="mx-auto w-full max-w-md">
                <div class="mb-8 text-center">
                    <a href="/" class="inline-flex items-center gap-3">
                        <span class="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-brand-700 text-white shadow-card">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4.5v15m7.5-7.5h-15M6.75 7.5h10.5v9H6.75z"/></svg>
                        </span>
                        <span class="text-left">
                            <span class="block text-base font-semibold tracking-tight text-ink-900">{{ config('app.name', 'Smart Hospital') }}</span>
                            <span class="block text-[11px] uppercase tracking-[0.18em] text-ink-500">Clinical Console</span>
                        </span>
                    </a>
                </div>

                <div class="ui-card px-6 py-6 sm:px-8">
                    {{ $slot }}
                </div>

                <p class="mt-6 text-center text-xs text-ink-500">Secure staff access &middot; {{ date('Y') }}</p>
            </div>
        </div>
    </body>
</html>
