@props(['navGroups' => [], 'activeBranch' => null])

<aside class="fixed inset-y-0 left-0 z-sidebar flex w-[272px] flex-col border-r border-ink-200 bg-white transition-all duration-200 lg:translate-x-0" :class="[sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0', sidebarCollapsed ? 'lg:w-20' : 'lg:w-[272px]']" aria-label="Primary navigation">
    <div class="flex h-16 items-center justify-between gap-3 border-b border-ink-200 px-4">
        <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3" @click="closeMobile()">
            <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-700 text-white shadow-card">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4.5v15m7.5-7.5h-15M6.75 7.5h10.5v9H6.75z"/></svg>
            </span>
            <span x-show="!sidebarCollapsed" x-transition.opacity class="min-w-0 overflow-hidden">
                <span class="block truncate text-sm font-semibold tracking-tight text-ink-900">{{ config('app.name', 'Smart Hospital') }}</span>
                <span class="block truncate text-[10px] font-semibold uppercase tracking-[0.18em] text-ink-500">Clinical ERP</span>
            </span>
        </a>
        <button type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-ink-200 text-ink-500 hover:bg-slate-50 lg:hidden" @click="closeMobile()" aria-label="Close menu">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6 6l12 12M18 6 6 18"/></svg>
        </button>
    </div>

    <div class="border-b border-ink-200 px-3 py-3" x-show="!sidebarCollapsed" x-transition>
        <label class="sr-only" for="sidebar-filter">Filter navigation</label>
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-ink-400">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="m21 21-4.35-4.35M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15Z"/></svg>
            </span>
            <input id="sidebar-filter" x-model="sidebarFilter" type="search" placeholder="Filter modules..." class="ui-input h-10 rounded-lg py-2 pl-9 pr-3 text-sm" autocomplete="off" />
        </div>
        @if($activeBranch)
            <a href="{{ route('branches.select') }}" class="mt-3 flex items-center justify-between gap-3 rounded-lg border border-brand-200 bg-brand-50/70 px-3 py-2 transition hover:border-brand-300">
                <span class="min-w-0">
                    <span class="block text-[10px] font-semibold uppercase tracking-[0.14em] text-brand-700">Active Branch</span>
                    <span class="block truncate text-sm font-semibold text-ink-900">{{ $activeBranch->name }}</span>
                </span>
                <span class="shrink-0 rounded-md bg-white px-2 py-1 text-[11px] font-semibold text-brand-800 ring-1 ring-brand-100 tabular-nums">{{ $activeBranch->code }}</span>
            </a>
        @endif
    </div>

    <nav class="flex-1 overflow-y-auto px-3 py-4">
        @foreach($navGroups as $group => $items)
            @php
                $visibleItems = collect($items)->filter(fn ($item) => empty($item['permission']) || auth()->user()?->can($item['permission']))->values();
            @endphp
            @if($visibleItems->isNotEmpty())
                <div class="mb-5" x-data="{ group: @js(strtolower($group)) }">
                    <div x-show="!sidebarCollapsed && (sidebarFilter === '' || group.includes(sidebarFilter.toLowerCase()) || {{ Js::from($visibleItems->pluck('label')->map(fn($l)=>strtolower($l))->values()) }}.some(l => l.includes(sidebarFilter.toLowerCase())))" class="px-3 pb-2 text-[10px] font-semibold uppercase tracking-[0.16em] text-ink-400">{{ $group }}</div>
                    <div class="space-y-1">
                        @foreach($visibleItems as $item)
                            @php $active = request()->routeIs($item['active']); @endphp
                            <a href="{{ route($item['route']) }}"
                               title="{{ __($item['label']) }}"
                               @click="closeMobile()"
                               x-show="sidebarFilter === '' || @js(strtolower($item['label'])) .includes(sidebarFilter.toLowerCase()) || group.includes(sidebarFilter.toLowerCase())"
                               class="ui-sidebar-link {{ $active ? 'ui-sidebar-link-active' : 'ui-sidebar-link-idle' }}"
                               :class="sidebarCollapsed ? 'justify-center px-2' : ''"
                               @if($active) aria-current="page" @endif>
                                <x-dynamic-component :component="'icons.' . $item['icon']" class="h-[18px] w-[18px] shrink-0 {{ $active ? 'text-white' : 'text-ink-400 group-hover:text-brand-700' }}" />
                                <span x-show="!sidebarCollapsed" class="truncate">{{ __($item['label']) }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    </nav>

    <div class="border-t border-ink-200 px-4 py-3">
        <div class="flex items-center justify-between gap-2 text-[10px] font-semibold uppercase tracking-[0.14em] text-ink-400">
            <span x-show="!sidebarCollapsed" class="truncate">Smart Hospital ERP</span>
            <span class="shrink-0 tabular-nums">v1.0</span>
        </div>
    </div>
</aside>
