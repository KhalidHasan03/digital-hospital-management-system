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
    </head>
    <body class="h-full font-sans antialiased bg-canvas text-ink-900">
        @php
            $activeBranch = $activeBranch ?? (app()->bound(\App\Support\BranchContext::class) ? app(\App\Support\BranchContext::class)->current() : null);
            $navGroups = $navGroups ?? [];
            $quickActions = $quickActions ?? [];
            $quickFindModules = $quickFindModules ?? [];
        @endphp

        <div x-data="{
            sidebarOpen: false,
            sidebarCollapsed: localStorage.getItem('hms.sidebarCollapsed') === '1',
            sidebarFilter: '',
            globalSearch: '',
            mobileSearchOpen: false,
            bannerOpen: true,
            quickFindOpen: false,
            quickFindLoading: false,
            quickFindError: '',
            quickFindResults: [],
            quickFindModules: @js($quickFindModules),
            quickFindRequestId: 0,
            toggleSidebar() {
                if (window.innerWidth < 1024) { this.sidebarOpen = !this.sidebarOpen; return; }
                this.sidebarCollapsed = !this.sidebarCollapsed;
                localStorage.setItem('hms.sidebarCollapsed', this.sidebarCollapsed ? '1' : '0');
            },
            closeMobile() { this.sidebarOpen = false; },
            matchingModules() {
                const term = this.globalSearch.trim().toLowerCase();
                return term ? this.quickFindModules.filter(module => module.label.toLowerCase().includes(term) || module.group.toLowerCase().includes(term)).slice(0, 6) : [];
            },
            async runQuickFind(value) {
                this.globalSearch = value ?? this.globalSearch;
                this.quickFindOpen = true;
                this.quickFindError = '';
                const query = this.globalSearch.trim();
                const requestId = ++this.quickFindRequestId;
                if (query.length < 2) {
                    this.quickFindLoading = false;
                    this.quickFindResults = [];
                    return;
                }
                this.quickFindLoading = true;
                try {
                    const url = new URL(@js(route('quick-find')), window.location.origin);
                    url.searchParams.set('q', query);
                    const response = await fetch(url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                    if (!response.ok) throw new Error('Quick find request failed');
                    const payload = await response.json();
                    if (requestId === this.quickFindRequestId) this.quickFindResults = payload.results || [];
                } catch (error) {
                    if (requestId === this.quickFindRequestId) this.quickFindError = 'Search is temporarily unavailable.';
                } finally {
                    if (requestId === this.quickFindRequestId) this.quickFindLoading = false;
                }
            }
        }" @keydown.escape.window="sidebarOpen = false" class="min-h-screen bg-canvas">
            <div x-show="sidebarOpen" x-cloak class="fixed inset-0 z-overlay bg-slate-900/40 lg:hidden" @click="closeMobile()" aria-hidden="true"></div>

            @include('layouts.partials.sidebar', ['navGroups' => $navGroups, 'activeBranch' => $activeBranch])

            <div class="relative min-w-0 overflow-x-hidden transition-[padding] duration-200" :class="sidebarCollapsed ? 'lg:pl-20' : 'lg:pl-[272px]'">
                @include('layouts.partials.topbar', ['activeBranch' => $activeBranch, 'quickActions' => $quickActions])

                @include('layouts.partials.quick-find')

                <main class="min-w-0 px-3 py-4 sm:px-6 sm:py-5 lg:px-7">
                    @isset($header)
                        <div class="mb-4 border-b border-ink-200 pb-4 sm:mb-5 sm:pb-5">
                            <div class="min-w-0">{{ $header }}</div>
                        </div>
                    @endisset

                    <div class="min-w-0">
                        {{ $slot }}
                    </div>
                </main>
            </div>
        </div>

        @stack('scripts')
    </body>
</html>
