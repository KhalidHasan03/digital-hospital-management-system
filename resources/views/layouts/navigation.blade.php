@php
    $activeBranch = app(\App\Support\BranchContext::class)->current();
    $navGroups = [
        'Core Operations' => [
            ['label' => 'Dashboard', 'route' => 'dashboard', 'active' => 'dashboard', 'permission' => null, 'icon' => 'layout-grid'],
            ['label' => 'Front Office', 'route' => 'front-office.visitors.index', 'active' => 'front-office.*', 'permission' => 'front-office.view', 'icon' => 'clipboard-list'],
            ['label' => 'Patients', 'route' => 'patients.index', 'active' => 'patients.*', 'permission' => 'patients.view', 'icon' => 'users'],
            ['label' => 'Appointments', 'route' => 'appointments.index', 'active' => 'appointments.*', 'permission' => 'appointments.view', 'icon' => 'calendar-check'],
        ],
        'Clinical' => [
            ['label' => 'OPD', 'route' => 'opd.visits.index', 'active' => 'opd.*', 'permission' => 'opd.view', 'icon' => 'stethoscope'],
            ['label' => 'IPD', 'route' => 'ipd.admissions.index', 'active' => 'ipd.*', 'permission' => 'ipd.view', 'icon' => 'bed-double'],
            ['label' => 'Beds', 'route' => 'beds.status', 'active' => 'beds.*', 'permission' => 'beds.view', 'icon' => 'bed-double'],
            ['label' => 'Pharmacy', 'route' => 'pharmacy.medicines.index', 'active' => 'pharmacy.*', 'permission' => 'pharmacy.view', 'icon' => 'pills'],
            ['label' => 'Pathology', 'route' => 'pathology.bills.index', 'active' => 'pathology.*', 'permission' => 'pathology.view', 'icon' => 'flask-conical'],
            ['label' => 'Radiology', 'route' => 'radiology.bills.index', 'active' => 'radiology.*', 'permission' => 'radiology.view', 'icon' => 'scan'],
            ['label' => 'Blood Bank', 'route' => 'blood-bank.index', 'active' => 'blood-bank.*', 'permission' => 'blood-bank.view', 'icon' => 'droplet'],
            ['label' => 'Ambulance', 'route' => 'ambulance.index', 'active' => 'ambulance.*', 'permission' => 'ambulance.view', 'icon' => 'ambulance'],
            ['label' => 'Birth / Death', 'route' => 'vital.index', 'active' => 'vital.*', 'permission' => 'vital.view', 'icon' => 'clipboard-list'],
        ],
        'Administration' => [
            ['label' => 'Billing', 'route' => 'billing.invoices.index', 'active' => 'billing.*', 'permission' => 'billing.view', 'icon' => 'receipt'],
            ['label' => 'Finance', 'route' => 'finance.income.index', 'active' => 'finance.*', 'permission' => 'finance.view', 'icon' => 'receipt'],
            ['label' => 'HR', 'route' => 'hr.attendance.index', 'active' => 'hr.*', 'permission' => 'hr.view', 'icon' => 'users'],
            ['label' => 'Referrals', 'route' => 'referrals.index', 'active' => 'referrals.*', 'permission' => 'referral.view', 'icon' => 'clipboard-list'],
            ['label' => 'Reports', 'route' => 'reports.index', 'active' => 'reports.*', 'permission' => 'reports.view', 'icon' => 'receipt'],
            ['label' => 'Staff', 'route' => 'staff.index', 'active' => 'staff.*', 'permission' => 'staff.view', 'icon' => 'users'],
            ['label' => 'Masters', 'route' => 'masters.index', 'active' => 'masters.*', 'permission' => 'settings.view', 'icon' => 'shield'],
        ],
    ];
@endphp

<aside class="fixed inset-y-0 left-0 z-40 flex w-72 flex-col border-r border-ink-200 bg-white transition-all duration-200 lg:translate-x-0" :class="[sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0', sidebarCollapsed ? 'lg:w-20' : 'lg:w-72']">
    <div class="flex h-16 items-center justify-between gap-3 border-b border-ink-200 px-5">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 min-w-0">
            <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-brand-700 text-white shadow-card">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4.5v15m7.5-7.5h-15M6.75 7.5h10.5v9H6.75z"/></svg>
            </span>
            <span x-show="!sidebarCollapsed" x-transition class="min-w-0 overflow-hidden">
                <span class="block truncate text-sm font-semibold tracking-tight text-ink-900">{{ config('app.name', 'Smart Hospital') }}</span>
                <span class="block truncate text-[11px] uppercase tracking-[0.18em] text-ink-500">Clinical Console</span>
            </span>
        </a>
        <button type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-ink-200 text-ink-500 hover:bg-ink-50 lg:hidden" @click="sidebarOpen = false" aria-label="Close menu">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6 6l12 12M18 6 6 18"/></svg>
        </button>
    </div>

    <div class="border-b border-ink-200 px-4 py-4" x-show="!sidebarCollapsed" x-transition>
        <label class="sr-only" for="sidebar-filter">Filter navigation</label>
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-ink-400">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="m21 21-4.35-4.35M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15Z"/></svg>
            </span>
            <input id="sidebar-filter" x-model="sidebarFilter" type="search" placeholder="Filter modules..." class="ui-input pl-9 py-2 text-sm" />
        </div>
        @if($activeBranch)
            <a href="{{ route('branches.select') }}" class="mt-3 flex items-center justify-between rounded-lg border border-brand-200 bg-brand-50 px-3 py-2">
                <span class="min-w-0">
                    <span class="block text-[11px] font-medium uppercase tracking-wide text-brand-700">Active Branch</span>
                    <span class="block truncate text-sm font-semibold text-ink-900">{{ $activeBranch->name }}</span>
                </span>
                <span class="ml-3 rounded-md bg-white px-2 py-1 text-xs font-semibold text-brand-800 tabular-nums">{{ $activeBranch->code }}</span>
            </a>
        @endif
    </div>

    <nav class="flex-1 overflow-y-auto px-3 py-4">
        @foreach($navGroups as $group => $items)
            @php
                $visibleItems = collect($items)->filter(fn ($item) => empty($item['permission']) || auth()->user()?->can($item['permission']))->values();
            @endphp
            @if($visibleItems->isNotEmpty())
                <div class="mb-5" x-data="{ group: @js($group) }">
                    <div x-show="!sidebarCollapsed" class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-[0.16em] text-ink-500">{{ $group }}</div>
                    <div class="space-y-1">
                        @foreach($visibleItems as $item)
                            @php $active = request()->routeIs($item['active']); @endphp
                            <a href="{{ route($item['route']) }}" title="{{ __($item['label']) }}"
                               x-show="sidebarFilter === '' || @js(strtolower($item['label'])) .includes(sidebarFilter.toLowerCase()) || @js(strtolower($group)) .includes(sidebarFilter.toLowerCase())"
                               class="group flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-brand-500/40 {{ $active ? 'bg-brand-700 text-white shadow-card' : 'text-ink-700 hover:bg-brand-50 hover:text-brand-800' }}"
                               :class="sidebarCollapsed ? 'justify-center px-2' : ''">
                                <x-dynamic-component :component="'icons.' . $item['icon']" class="h-[18px] w-[18px] shrink-0" />
                                <span x-show="!sidebarCollapsed" class="truncate">{{ __($item['label']) }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    </nav>

    <div class="border-t border-ink-200 px-4 py-3">
        <div class="flex items-center justify-between gap-2 text-[10px] font-medium uppercase tracking-wider text-ink-400">
            <span x-show="!sidebarCollapsed" class="truncate">HMS · Clinical Console</span>
            <span class="shrink-0">v1.0</span>
        </div>
    </div>
</aside>


