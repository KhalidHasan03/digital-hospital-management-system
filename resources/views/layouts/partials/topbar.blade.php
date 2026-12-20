@props(['activeBranch' => null, 'quickActions' => []])

<header class="sticky top-0 z-topbar h-16 border-b border-ink-200 bg-white/95 backdrop-blur supports-[backdrop-filter]:bg-white/90">
    <div class="flex h-16 min-w-0 items-center gap-2 px-3 sm:gap-3 sm:px-5 lg:px-6">
        <button type="button" class="ui-icon-btn shrink-0" @click="toggleSidebar()" aria-label="Toggle sidebar">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 5.5h16v13H4zM9 5.5v13"/></svg>
        </button>

        <a href="{{ route('dashboard') }}" class="ui-icon-btn hidden shrink-0 sm:inline-flex" aria-label="Dashboard">
            <x-icons.layout-grid class="h-4 w-4" />
        </a>

        <div class="relative min-w-0 flex-1 md:max-w-md xl:max-w-lg">
            <label class="sr-only" for="global-quick-find">Quick find</label>
            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-ink-400">
                <x-icons.search class="h-4 w-4" />
            </span>
            <input id="global-quick-find"
                   x-model="globalSearch"
                   @input.debounce.250ms="runQuickFind($event.target.value)"
                   @focus="quickFindOpen = true"
                   @keydown.escape.window="quickFindOpen = false"
                   @keydown.slash.window.prevent="if (!['INPUT','TEXTAREA','SELECT'].includes(document.activeElement?.tagName)) $el.focus()"
                   type="search"
                   placeholder="Search patient, invoice, module..."
                   class="ui-input h-10 w-full rounded-lg border-ink-200 bg-slate-50/70 py-2 pl-9 pr-14 text-sm"
                   autocomplete="off" />
            <span class="pointer-events-none absolute inset-y-0 right-3 hidden items-center text-[10px] font-semibold tracking-wide text-ink-400 lg:flex">/</span>
        </div>

        <div class="ml-auto flex shrink-0 items-center gap-1.5 sm:gap-2">
            @if($activeBranch)
                <a href="{{ route('branches.select') }}" class="hidden max-w-44 items-center gap-2 rounded-lg border border-brand-200 bg-brand-50 px-2.5 py-2 text-xs font-semibold text-brand-800 transition hover:bg-brand-100/70 lg:inline-flex" title="Active branch: {{ $activeBranch->name }}">
                    <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-success"></span>
                    <span class="truncate tabular-nums">{{ $activeBranch->code }}</span>
                    <span class="hidden truncate xl:inline">{{ $activeBranch->name }}</span>
                </a>
            @endif

            <x-dropdown align="right" width="56">
                <x-slot name="trigger">
                    <button type="button" class="inline-flex h-10 shrink-0 items-center gap-2 rounded-lg bg-brand-700 px-3 text-sm font-semibold text-white shadow-card transition hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500/35 focus:ring-offset-1" aria-label="Quick create">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 5v14m7-7H5"/></svg>
                        <span class="hidden sm:inline">New</span>
                        <x-icons.chevron-down class="h-4 w-4 text-teal-100" />
                    </button>
                </x-slot>
                <x-slot name="content">
                    <div class="border-b border-ink-100 px-4 py-2.5">
                        <p class="ui-kicker">Quick Create</p>
                    </div>
                    @forelse($quickActions as $action)
                        @can($action['permission'])
                            <x-dropdown-link :href="route($action['route'])" class="flex items-center gap-2.5">
                                <x-dynamic-component :component="'icons.' . $action['icon']" class="h-4 w-4 text-brand-700" />
                                <span>{{ __($action['label']) }}</span>
                            </x-dropdown-link>
                        @endcan
                    @empty
                        <div class="px-4 py-3 text-sm text-ink-500">No quick actions available.</div>
                    @endforelse
                </x-slot>
            </x-dropdown>

            @can('beds.view')
                <a href="{{ route('beds.status') }}" class="ui-icon-btn hidden md:inline-flex" title="Bed Status" aria-label="Bed Status">
                    <x-icons.bed class="h-4 w-4" />
                </a>
            @endcan

            <x-dropdown align="right" width="56">
                <x-slot name="trigger">
                    <button class="inline-flex h-10 shrink-0 items-center gap-2 rounded-lg border border-ink-200 bg-white px-2.5 text-sm font-medium text-ink-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-brand-500/25 focus:ring-offset-1" aria-label="User menu">
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-md bg-brand-700 text-[11px] font-bold text-white">{{ strtoupper(substr(Auth::user()?->name ?? 'U', 0, 1)) }}</span>
                        <span class="hidden max-w-28 truncate md:block">{{ Auth::user()?->name ?? 'User' }}</span>
                        <x-icons.chevron-down class="h-4 w-4 text-ink-400" />
                    </button>
                </x-slot>
                <x-slot name="content">
                    <div class="border-b border-ink-100 px-4 py-3">
                        <div class="truncate text-sm font-semibold text-ink-900">{{ Auth::user()?->name ?? 'User' }}</div>
                        <div class="truncate text-xs text-ink-500">{{ Auth::user()?->email ?? '' }}</div>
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
    </div>
</header>
