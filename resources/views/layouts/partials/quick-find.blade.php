<div x-show="quickFindOpen && (matchingModules().length > 0 || quickFindResults.length > 0 || quickFindLoading || quickFindError || globalSearch.trim().length >= 2)"
     x-cloak
     @click.outside="if (!$event.target.closest('#global-quick-find') && !$event.target.closest('#mobile-quick-find')) quickFindOpen = false"
     class="absolute left-3 right-3 top-[4.25rem] z-popover overflow-hidden rounded-xl border border-ink-200 bg-white shadow-overlay sm:left-auto sm:right-5 sm:w-[30rem] lg:right-6">
    <div class="border-b border-ink-100 px-4 py-3">
        <p class="ui-kicker">Quick Find</p>
        <p class="mt-1 text-xs text-ink-500">Search modules and records in your active branch.</p>
    </div>

    <template x-if="matchingModules().length">
        <div class="border-b border-ink-100 py-2">
            <p class="px-4 py-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-ink-400">Modules</p>
            <template x-for="module in matchingModules()" :key="module.url">
                <a :href="module.url" @click="quickFindOpen = false" class="flex items-center gap-3 px-4 py-2 text-sm text-ink-700 transition hover:bg-brand-50 hover:text-brand-800">
                    <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-brand-50 text-brand-700"><x-icons.layout-grid class="h-4 w-4" /></span>
                    <span class="min-w-0 flex-1 truncate" x-text="module.label"></span>
                    <span class="shrink-0 text-[11px] text-ink-400" x-text="module.group"></span>
                </a>
            </template>
        </div>
    </template>

    <template x-if="quickFindLoading">
        <div class="px-4 py-4 text-sm text-ink-500">Searching records...</div>
    </template>
    <template x-if="quickFindError">
        <div class="px-4 py-4 text-sm text-danger" x-text="quickFindError"></div>
    </template>
    <template x-if="!quickFindLoading && !quickFindError && globalSearch.trim().length >= 2 && quickFindResults.length === 0">
        <div class="px-4 py-4 text-sm text-ink-500">No accessible records matched that search.</div>
    </template>

    <template x-if="quickFindResults.length">
        <div class="max-h-80 overflow-y-auto py-2">
            <p class="px-4 py-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-ink-400">Records</p>
            <template x-for="(result, index) in quickFindResults" :key="result.type + '-' + result.url + '-' + index">
                <a :href="result.url" @click="quickFindOpen = false" class="flex items-start gap-3 px-4 py-2.5 transition hover:bg-brand-50">
                    <span class="mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-slate-100 text-ink-500"><x-icons.search class="h-4 w-4" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="flex items-center justify-between gap-2">
                            <span class="truncate text-sm font-semibold text-ink-900" x-text="result.label"></span>
                            <span class="ui-pill ui-pill-info shrink-0" x-text="result.type"></span>
                        </span>
                        <span class="mt-0.5 block truncate text-xs text-ink-500" x-text="result.detail"></span>
                    </span>
                </a>
            </template>
        </div>
    </template>
</div>
