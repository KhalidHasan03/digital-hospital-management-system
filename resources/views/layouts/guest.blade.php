<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'United Hospital Limited') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&family=inter:400,500,600&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>
            .auth-scroll::-webkit-scrollbar { width: 4px; }
            .auth-scroll::-webkit-scrollbar-track { background: transparent; }
            .auth-scroll::-webkit-scrollbar-thumb { background: #CBD5E1; border-radius: 9999px; }
            .auth-scroll::-webkit-scrollbar-thumb:hover { background: #94A3B8; }
        </style>
    </head>
    <body class="h-full min-h-screen bg-white font-sans text-slate-900 antialiased">
        @php
            $appName = config('app.name', 'United Hospital Limited');
            $portalLabel = request()->routeIs('register') ? 'STAFF REGISTRATION' : 'STAFF PORTAL';
            $highlights = [
                [
                    'date' => 'SYSTEM UPDATE',
                    'title' => 'Unified clinical workspace',
                    'description' => 'Access OPD, IPD, billing, pharmacy, and lab workflows from one secure role-based console.',
                ],
                [
                    'date' => 'PATIENT CARE',
                    'title' => 'Faster patient journeys',
                    'description' => 'Track appointments, admissions, prescriptions, and reports with a cleaner, branch-aware workflow.',
                ],
                [
                    'date' => 'SECURITY',
                    'title' => 'Secure staff access',
                    'description' => 'Permission-controlled modules and audited actions help protect sensitive hospital operations and records.',
                ],
                [
                    'date' => 'OPERATIONS',
                    'title' => 'Real-time operational visibility',
                    'description' => 'Monitor key counters, collections, and daily activity with reliable dashboard and reporting tools.',
                ],
            ];
        @endphp

        <div class="grid min-h-screen grid-cols-1 lg:grid-cols-2">
            <aside class="relative hidden overflow-hidden border-r border-slate-200/80 bg-gradient-to-b from-white via-slate-50 to-[#EAF8F5] lg:flex lg:flex-col">
                <div class="pointer-events-none absolute -right-24 -top-24 h-72 w-72 rounded-full bg-teal-100/60 blur-3xl"></div>
                <div class="pointer-events-none absolute bottom-0 left-0 h-64 w-64 rounded-full bg-emerald-50 blur-3xl"></div>

                <div class="relative flex h-full flex-col justify-between p-10 xl:p-16">
                    <div>
                        <div class="flex items-center gap-3">
                            <span class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-teal-600 text-white shadow-sm ring-1 ring-teal-700/10">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M12 4.5v15m7.5-7.5h-15" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M7.5 7.5h9v9h-9z" />
                                </svg>
                            </span>
                            <div>
                                <p class="text-base font-semibold tracking-tight text-slate-900">{{ $appName }}</p>
                                <p class="text-[11px] font-medium uppercase tracking-[0.18em] text-slate-500">Clinical Enterprise Portal</p>
                            </div>
                        </div>

                        <div class="mt-10">
                            <span class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/90 px-3.5 py-1.5 text-[11px] font-semibold uppercase tracking-[0.16em] text-slate-600 shadow-sm">
                                <span class="h-1.5 w-1.5 rounded-full bg-teal-500"></span>
                                {{ $portalLabel }}
                            </span>

                            <h2 class="mt-6 max-w-md text-3xl font-semibold leading-tight tracking-tight text-slate-900 xl:text-4xl">
                                What’s new in <span class="text-teal-700">{{ $appName }}</span>
                            </h2>
                            <p class="mt-3 max-w-lg text-sm leading-6 text-slate-600">
                                A secure, modern workspace built for hospital teams to manage care delivery and operations with confidence.
                            </p>

                            <div class="auth-scroll mt-8 max-h-[420px] overflow-y-auto pr-4">
                                <div class="space-y-7 border-l border-slate-200 pl-6">
                                    @foreach ($highlights as $item)
                                        <article class="relative">
                                            <span class="absolute -left-[31px] top-1.5 h-2.5 w-2.5 rounded-full border-2 border-white bg-teal-500 ring-1 ring-teal-100"></span>
                                            <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-slate-500">{{ $item['date'] }}</p>
                                            <h3 class="mt-2 text-base font-semibold text-slate-900">{{ $item['title'] }}</h3>
                                            <p class="mt-1.5 text-sm leading-6 text-slate-600 line-clamp-2">{{ $item['description'] }}</p>
                                            <span class="mt-3 inline-flex items-center rounded-full bg-sky-50 px-3 py-1 text-xs font-medium text-teal-700 ring-1 ring-inset ring-teal-100">
                                                Portal highlight
                                            </span>
                                        </article>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="relative mt-10 flex items-center justify-between gap-4 border-t border-slate-200/80 pt-6 text-xs text-slate-500">
                        <p>&copy; {{ date('Y') }} {{ $appName }}. All rights reserved.</p>
                        <p class="hidden sm:block">Secure access for authorized staff</p>
                    </div>
                </div>
            </aside>

            <main class="flex min-h-screen flex-col justify-center bg-white px-6 py-10 sm:px-8 lg:px-12">
                <div class="mx-auto w-full max-w-[420px]">
                    <div class="mb-8 lg:hidden">
                        <a href="/" class="inline-flex items-center gap-3">
                            <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-teal-600 text-white shadow-sm">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M12 4.5v15m7.5-7.5h-15" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M7.5 7.5h9v9h-9z" />
                                </svg>
                            </span>
                            <span class="text-left">
                                <span class="block text-sm font-semibold tracking-tight text-slate-900">{{ $appName }}</span>
                                <span class="block text-[10px] font-medium uppercase tracking-[0.16em] text-slate-500">Clinical Portal</span>
                            </span>
                        </a>
                    </div>

                    {{ $slot }}

                    <p class="mt-10 text-center text-xs text-slate-500 lg:hidden">&copy; {{ date('Y') }} {{ $appName }}. All rights reserved.</p>
                </div>
            </main>
        </div>
    </body>
</html>
