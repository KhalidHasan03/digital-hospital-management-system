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
        @php
            $activeBranch = app(\App\Support\BranchContext::class)->current();
            $navGroups = [
                'Core Operations' => [
                    ['label' => 'Dashboard', 'route' => 'dashboard', 'active' => 'dashboard', 'permission' => null],
                    ['label' => 'Front Office', 'route' => 'front-office.visitors.index', 'active' => 'front-office.*', 'permission' => 'front-office.view'],
                    ['label' => 'Patients', 'route' => 'patients.index', 'active' => 'patients.*', 'permission' => 'patients.view'],
                    ['label' => 'Appointments', 'route' => 'appointments.index', 'active' => 'appointments.*', 'permission' => 'appointments.view'],
                ],
                'Clinical' => [
                    ['label' => 'OPD', 'route' => 'opd.visits.index', 'active' => 'opd.*', 'permission' => 'opd.view'],
                    ['label' => 'IPD', 'route' => 'ipd.admissions.index', 'active' => 'ipd.*', 'permission' => 'ipd.view'],
                    ['label' => 'Beds', 'route' => 'beds.status', 'active' => 'beds.*', 'permission' => 'beds.view'],
                    ['label' => 'Pharmacy', 'route' => 'pharmacy.medicines.index', 'active' => 'pharmacy.*', 'permission' => 'pharmacy.view'],
                    ['label' => 'Pathology', 'route' => 'pathology.bills.index', 'active' => 'pathology.*', 'permission' => 'pathology.view'],
                    ['label' => 'Radiology', 'route' => 'radiology.bills.index', 'active' => 'radiology.*', 'permission' => 'radiology.view'],
                    ['label' => 'Blood Bank', 'route' => 'blood-bank.index', 'active' => 'blood-bank.*', 'permission' => 'blood-bank.view'],
                    ['label' => 'Ambulance', 'route' => 'ambulance.index', 'active' => 'ambulance.*', 'permission' => 'ambulance.view'],
                    ['label' => 'Birth / Death', 'route' => 'vital.index', 'active' => 'vital.*', 'permission' => 'vital.view'],
                ],
                'Administration' => [
                    ['label' => 'Billing', 'route' => 'billing.invoices.index', 'active' => 'billing.*', 'permission' => 'billing.view'],
                    ['label' => 'Finance', 'route' => 'finance.income.index', 'active' => 'finance.*', 'permission' => 'finance.view'],
                    ['label' => 'HR', 'route' => 'hr.attendance.index', 'active' => 'hr.*', 'permission' => 'hr.view'],
                    ['label' => 'Referrals', 'route' => 'referrals.index', 'active' => 'referrals.*', 'permission' => 'referral.view'],
                    ['label' => 'Reports', 'route' => 'reports.index', 'active' => 'reports.*', 'permission' => 'reports.view'],
                    ['label' => 'Staff', 'route' => 'staff.index', 'active' => 'staff.*', 'permission' => 'staff.view'],
                    ['label' => 'Masters', 'route' => 'masters.index', 'active' => 'masters.*', 'permission' => 'settings.view'],
                ],
            ];
            $quickActions = [
                ['label' => 'New Patient', 'route' => 'patients.create', 'permission' => 'patients.add', 'icon' => 'users'],
                ['label' => 'New Appointment', 'route' => 'appointments.create', 'permission' => 'appointments.add', 'icon' => 'calendar-check'],
                ['label' => 'New OPD Visit', 'route' => 'opd.visits.create', 'permission' => 'opd.add', 'icon' => 'stethoscope'],
                ['label' => 'New Invoice', 'route' => 'billing.invoices.create', 'permission' => 'billing.add', 'icon' => 'receipt'],
            ];
            $quickFindModules = collect($navGroups)
                ->flatMap(fn ($items, $group) => collect($items)
                    ->filter(fn ($item) => empty($item['permission']) || auth()->user()?->can($item['permission']))
                    ->map(fn ($item) => [
                        'label' => __($item['label']),
                        'group' => $group,
                        'url' => route($item['route']),
                    ]))
                ->values();
        @endphp
        <div x-data="{
            sidebarOpen: false,
            sidebarCollapsed: false,
            sidebarFilter: '',
            bannerOpen: true,
            quickFindOpen: false,
            quickFindLoading: false,
            quickFindError: '',
            quickFindResults: [],
            quickFindModules: @js($quickFindModules),
            quickFindTimer: null,
            quickFindRequestId: 0,
            matchingModules() {
                const term = this.sidebarFilter.trim().toLowerCase();
                return term ? this.quickFindModules.filter(module => module.label.toLowerCase().includes(term) || module.group.toLowerCase().includes(term)).slice(0, 5) : [];
            },
            runQuickFind(value) {
                this.sidebarFilter = value;
                this.quickFindOpen = true;
                this.quickFindError = '';
                if (this.quickFindTimer) clearTimeout(this.quickFindTimer);
                const query = value.trim();
                const requestId = ++this.quickFindRequestId;
                if (query.length < 2) {
                    this.quickFindLoading = false;
                    this.quickFindResults = [];
                    return;
                }
                this.quickFindLoading = true;
                this.quickFindTimer = setTimeout(async () => {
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
                }, 250);
            }
        }" class="min-h-screen bg-canvas">
            <div x-show="sidebarOpen" x-cloak class="fixed inset-0 z-30 bg-ink-900/40 lg:hidden" @click="sidebarOpen = false"></div>

            @include('layouts.navigation')

            <div class="relative transition-[padding] duration-200" :class="sidebarCollapsed ? 'lg:pl-20' : 'lg:pl-72'">
                <header class="sticky top-0 z-20 h-14 overflow-hidden border-b border-ink-200 bg-white/95 backdrop-blur">
                    <div class="flex h-14 min-w-0 items-center gap-2 px-3 sm:gap-3 sm:px-5 lg:px-7">
                        <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-ink-200 text-ink-600 transition hover:border-brand-200 hover:bg-brand-50 hover:text-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500" @click="if (window.innerWidth < 1024) { sidebarOpen = true } else { sidebarCollapsed = !sidebarCollapsed }" aria-label="Toggle sidebar">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 5.5h16v13H4zM9 5.5v13"/></svg>
                        </button>

                        <div class="relative hidden min-w-0 flex-1 md:block md:max-w-xs xl:max-w-sm">
                            <label class="sr-only" for="global-nav-filter">Quick find</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-ink-400">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="m21 21-4.35-4.35M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15Z"/></svg>
                                </span>
                                <input id="global-nav-filter" x-model="sidebarFilter" @input="runQuickFind($event.target.value)" @focus="quickFindOpen = true" @keydown.escape="quickFindOpen = false" type="search" placeholder="Quick find records or modules" class="ui-input h-9 w-full rounded-lg border-ink-200 bg-canvas/70 py-1.5 pl-9 pr-16 text-sm" />
                                <span class="pointer-events-none absolute inset-y-0 right-2.5 hidden items-center text-[10px] font-medium text-ink-400 lg:flex">/ to filter</span>
                            </div>
                        </div>

                        <div class="relative min-w-0 flex-1 md:hidden">
                            <span class="pointer-events-none absolute inset-y-0 left-2.5 flex items-center text-ink-400"><x-icons.search class="h-4 w-4" /></span>
                            <input id="global-nav-filter-mobile" x-model="sidebarFilter" @input="runQuickFind($event.target.value)" @focus="quickFindOpen = true" @keydown.escape="quickFindOpen = false" type="search" aria-label="Quick find records or modules" placeholder="Quick find..." class="h-9 w-full min-w-0 rounded-lg border border-ink-200 bg-canvas/70 py-1 pl-8 pr-2 text-sm text-ink-900 placeholder:text-ink-400 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20" />
                        </div>

                        @if($activeBranch)
                            <a href="{{ route('branches.select') }}" class="hidden max-w-40 shrink-0 items-center gap-2 rounded-lg border border-brand-200 bg-brand-50 px-2.5 py-1.5 text-xs font-semibold text-brand-800 sm:inline-flex" title="Active branch: {{ $activeBranch->name }}">
                                <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-success"></span>
                                <span class="truncate">{{ $activeBranch->code }} · {{ $activeBranch->name }}</span>
                            </a>
                        @endif

                        <x-dropdown align="right" width="48">
                            <x-slot name="trigger">
                                <button class="inline-flex h-9 shrink-0 items-center gap-2 rounded-lg border border-ink-200 bg-white px-2.5 text-sm font-medium text-ink-700 transition hover:bg-ink-50 focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:ring-offset-1">
                                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-md bg-brand-700 text-[10px] font-bold text-white">{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}</span>
                                    <span class="hidden max-w-28 truncate sm:block">{{ Auth::user()->name }}</span>
                                    <svg class="h-4 w-4 text-ink-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
                                </button>
                            </x-slot>
                            <x-slot name="content">
                                <div class="px-4 py-3 border-b border-ink-100">
                                    <div class="text-sm font-medium text-ink-900 truncate">{{ Auth::user()->name }}</div>
                                    <div class="text-xs text-ink-500 truncate">{{ Auth::user()->email }}</div>
                                </div>
                                <x-dropdown-link :href="route('branches.select')">{{ __('Switch Branch') }}</x-dropdown-link>
                                <x-dropdown-link :href="route('profile.edit')">{{ __('Profile') }}</x-dropdown-link>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">{{ __('Log Out') }}</x-dropdown-link>
                                </form>
                            </x-slot>
                        </x-dropdown>
                    </div>
                </header>

                <div x-show="quickFindOpen && (matchingModules().length > 0 || quickFindResults.length > 0 || quickFindLoading || quickFindError)" x-cloak @click.outside="quickFindOpen = false" class="absolute right-3 top-14 z-50 w-[min(calc(100vw-1.5rem),24rem)] overflow-hidden rounded-xl border border-ink-200 bg-white shadow-xl sm:right-5 lg:right-7">
                    <div class="border-b border-ink-100 px-4 py-2.5">
                        <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-ink-500">Quick Find</p>
                        <p class="mt-0.5 text-xs text-ink-400">Records you can access in the active branch</p>
                    </div>
                    <template x-if="matchingModules().length">
                        <div class="border-b border-ink-100 py-1.5">
                            <p class="px-4 py-1 text-[10px] font-semibold uppercase tracking-wider text-ink-400">Modules</p>
                            <template x-for="module in matchingModules()" :key="module.url">
                                <a :href="module.url" @click="quickFindOpen = false" class="flex items-center gap-3 px-4 py-2 text-sm text-ink-700 transition hover:bg-brand-50 hover:text-brand-800">
                                    <x-icons.layout-grid class="h-4 w-4 shrink-0 text-brand-700" />
                                    <span class="min-w-0 flex-1 truncate" x-text="module.label"></span>
                                    <span class="shrink-0 text-[11px] text-ink-400" x-text="module.group"></span>
                                </a>
                            </template>
                        </div>
                    </template>
                    <template x-if="quickFindLoading">
                        <p class="px-4 py-3 text-sm text-ink-500">Searching accessible records…</p>
                    </template>
                    <template x-if="quickFindError">
                        <p class="px-4 py-3 text-sm text-danger" x-text="quickFindError"></p>
                    </template>
                    <template x-if="!quickFindLoading && !quickFindError && sidebarFilter.trim().length >= 2 && quickFindResults.length === 0">
                        <p class="px-4 py-3 text-sm text-ink-500">No accessible records matched that search.</p>
                    </template>
                    <template x-if="quickFindResults.length">
                        <div class="max-h-72 overflow-y-auto py-1.5">
                            <p class="px-4 py-1 text-[10px] font-semibold uppercase tracking-wider text-ink-400">Records</p>
                            <template x-for="(result, index) in quickFindResults" :key="result.type + '-' + result.url + '-' + index">
                                <a :href="result.url" @click="quickFindOpen = false" class="flex items-start gap-3 px-4 py-2.5 transition hover:bg-brand-50">
                                    <span class="mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-canvas text-brand-700"><x-icons.search class="h-4 w-4" /></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="flex items-center justify-between gap-2"><span class="truncate text-sm font-semibold text-ink-900" x-text="result.label"></span><span class="shrink-0 rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-semibold text-brand-800" x-text="result.type"></span></span>
                                        <span class="mt-0.5 block truncate text-xs text-ink-500" x-text="result.detail"></span>
                                    </span>
                                </a>
                            </template>
                        </div>
                    </template>
                    <template x-if="sidebarFilter.trim().length < 2 && !matchingModules().length">
                        <p class="px-4 py-3 text-sm text-ink-500">Enter at least two characters to search records.</p>
                    </template>
                </div>

                <main class="px-4 py-5 sm:px-6 lg:px-8">
                    @isset($header)
                        <div class="mb-5 flex min-w-0 flex-col gap-3 border-b border-ink-200 pb-5 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0 flex-1">{{ $header }}</div>
                            <x-dropdown align="right" width="48" contentClasses="py-1 bg-white">
                                <x-slot name="trigger">
                                    <button type="button" class="inline-flex h-10 shrink-0 items-center gap-2 rounded-lg bg-brand-700 px-4 text-sm font-semibold text-white shadow-card transition hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 5v14m7-7H5"/></svg><span>New</span>
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="m6 9 6 6 6-6"/></svg>
                                    </button>
                                </x-slot>
                                <x-slot name="content">
                                    @foreach($quickActions as $action)
                                        @can($action['permission'])
                                            <x-dropdown-link :href="route($action['route'])" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-ink-700 transition hover:bg-brand-50 hover:text-brand-800">
                                                <x-dynamic-component :component="'icons.' . $action['icon']" class="h-4 w-4 shrink-0 text-brand-700" />{{ $action['label'] }}
                                            </x-dropdown-link>
                                        @endcan
                                    @endforeach
                                </x-slot>
                            </x-dropdown>
                        </div>
                    @endisset
                    <div class="space-y-3">
                        @if (session('status'))
                            <div x-show="bannerOpen" class="flex items-start justify-between gap-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                                <div class="flex items-start gap-3">
                                    <span class="mt-0.5 inline-flex h-5 w-5 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m5 13 4 4L19 7"/></svg>
                                    </span>
                                    <span>{{ session('status') }}</span>
                                </div>
                                <button type="button" class="text-emerald-700 hover:text-emerald-900" @click="bannerOpen = false" aria-label="Dismiss">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6 6l12 12M18 6 6 18"/></svg>
                                </button>
                            </div>
                        @endif
                        @if ($errors->any())
                            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">
                                <div class="font-medium">Please review the following:</div>
                                <ul class="mt-2 list-disc list-inside space-y-1">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>

                    <div class="{{ (session('status') || $errors->any()) ? 'mt-6' : '' }}">
                        {{ $slot }}
                    </div>
                </main>
            </div>
        </div>
    </body>
</html>
