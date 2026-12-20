<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="ui-kicker">Clinical</p>
                <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">Bed Status Board</h1>
                <p class="mt-1 text-sm text-ink-500">Live ward occupancy and bed availability.</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="ui-pill ui-pill-neutral tabular-nums">{{ $occupancy['occupied'] }}/{{ $occupancy['total'] }} occupied</span>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6" x-data="{ selected: null, openBed(bed){ this.selected = bed; $dispatch('open-modal', 'bed-details'); } }">
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Bed occupancy summary">
            <x-ui.kpi-card label="Total Beds" :value="number_format((int) $occupancy['total'])" hint="Configured beds" tone="brand">
                <x-slot name="icon"><svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M3 7.5h10.5A2.5 2.5 0 0 1 16 10v6.5M3 18V6m0 8h18m0 4v-5.5A2.5 2.5 0 0 0 18.5 10H16"/></svg></x-slot>
            </x-ui.kpi-card>
            <x-ui.kpi-card label="Occupied" :value="number_format((int) $occupancy['occupied'])" hint="Active allotments" tone="danger">
                <x-slot name="icon"><svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.1a7.5 7.5 0 0 1 15 0"/></svg></x-slot>
            </x-ui.kpi-card>
            <x-ui.kpi-card label="Available" :value="number_format((int) $occupancy['available'])" hint="Ready for admission" tone="success">
                <x-slot name="icon"><svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="m4.5 12.75 6 6 9-13.5"/></svg></x-slot>
            </x-ui.kpi-card>
            <x-ui.kpi-card label="Occupancy" :value="number_format((float) $occupancy['percent'], 2).' %'" hint="Current utilization" tone="warning">
                <x-slot name="icon"><svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M3 3v18h18M7 16v-5m5 5V7m5 9v-8"/></svg></x-slot>
            </x-ui.kpi-card>
        </section>

        <section class="ui-card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-ink-200 px-4 py-3 sm:px-5">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-brand-50 text-brand-700 ring-1 ring-brand-100">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M3 7.5h10.5A2.5 2.5 0 0 1 16 10v6.5M3 18V6m0 8h18m0 4v-5.5A2.5 2.5 0 0 0 18.5 10H16"/></svg>
                    </span>
                    <div>
                        <h2 class="text-sm font-semibold text-ink-900">Bed board</h2>
                        <p class="text-xs text-ink-500">Click a bed to view current assignment details.</p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-success-soft px-2.5 py-1 font-semibold text-success ring-1 ring-success-ring"><span class="h-1.5 w-1.5 rounded-full bg-success"></span>Available</span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-danger-soft px-2.5 py-1 font-semibold text-danger ring-1 ring-danger-ring"><span class="h-1.5 w-1.5 rounded-full bg-danger"></span>Occupied</span>
                </div>
            </div>

            @if($beds->isEmpty())
                <div class="p-6">
                    <x-ui.empty-state title="No beds configured" description="Beds will appear here once they are created in the system." />
                </div>
            @else
                <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 sm:p-5 xl:grid-cols-3 2xl:grid-cols-4">
                    @foreach($beds as $bed)
                        @php
                            $a = $allotments->get($bed->id);
                            $isOccupied = $a !== null;
                            $statusLabel = $isOccupied ? 'Occupied' : ucfirst((string) ($bed->status ?? 'available'));
                            $statusTone = $isOccupied ? 'border-danger-ring bg-danger-soft/40' : 'border-success-ring bg-success-soft/30';
                            $dot = $isOccupied ? 'bg-danger' : 'bg-success';
                        @endphp
                        <button type="button"
                            class="group rounded-xl border {{ $statusTone }} p-4 text-left transition hover:-translate-y-0.5 hover:shadow-card focus:outline-none focus:ring-2 focus:ring-brand-500/30"
                            @click="openBed(@js([
                                'name' => $bed->name,
                                'code' => $bed->code,
                                'group' => $bed->bedGroup?->name,
                                'floor' => $bed->bedGroup?->floor?->name,
                                'type' => $bed->bedType?->name,
                                'status' => $statusLabel,
                                'occupied' => $isOccupied,
                                'patient' => $a?->patient?->name,
                                'uhid' => $a?->patient?->uhid ?? $a?->patient?->patient_no,
                                'admission' => $a?->admission?->admission_no ?? $a?->admission_id,
                            ]))">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-ink-900">{{ $bed->name }}</p>
                                    <p class="mt-0.5 text-xs text-ink-500 tabular-nums">{{ $bed->code ?: 'No code' }}</p>
                                </div>
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/80 px-2 py-1 text-[11px] font-semibold {{ $isOccupied ? 'text-danger ring-1 ring-danger-ring' : 'text-success ring-1 ring-success-ring' }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $dot }}"></span>{{ $statusLabel }}
                                </span>
                            </div>
                            <div class="mt-4 space-y-1.5 text-xs text-ink-600">
                                <p class="truncate"><span class="text-ink-400">Group/Floor:</span> {{ $bed->bedGroup?->name ?: '—' }} / {{ $bed->bedGroup?->floor?->name ?: '—' }}</p>
                                <p class="truncate"><span class="text-ink-400">Type:</span> {{ $bed->bedType?->name ?: '—' }}</p>
                                <p class="truncate"><span class="text-ink-400">Patient:</span> <span class="font-medium text-ink-800">{{ $a?->patient?->name ?: '—' }}</span></p>
                            </div>
                            <div class="mt-4 flex items-center justify-between text-xs">
                                <span class="text-ink-400">View details</span>
                                <svg class="h-4 w-4 text-ink-400 transition group-hover:translate-x-0.5 group-hover:text-brand-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="m9 5 7 7-7 7"/></svg>
                            </div>
                        </button>
                    @endforeach
                </div>
            @endif
        </section>

        <x-modal name="bed-details" maxWidth="lg" focusable>
            <div class="border-b border-ink-100 px-6 py-5">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="ui-kicker">Bed Details</p>
                        <h2 class="mt-1 text-lg font-semibold tracking-tight text-ink-900" x-text="selected?.name || 'Bed'"></h2>
                        <p class="mt-1 text-sm text-ink-500" x-text="selected?.code ? ('Code: ' + selected.code) : 'No bed code'"></p>
                    </div>
                    <button type="button" class="ui-icon-btn -mr-1" x-on:click="$dispatch('close')" aria-label="Close">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6 18 18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>
            <div class="px-6 py-5 space-y-4">
                <div class="flex items-center gap-2">
                    <span class="ui-label mb-0">Status</span>
                    <template x-if="selected">
                        <span class="ui-pill" :class="selected.occupied ? 'ui-pill-danger' : 'ui-pill-success'" x-text="selected.status"></span>
                    </template>
                </div>
                <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                    <div><dt class="text-ink-500">Group</dt><dd class="mt-1 font-medium text-ink-900" x-text="selected?.group || '—'"></dd></div>
                    <div><dt class="text-ink-500">Floor</dt><dd class="mt-1 font-medium text-ink-900" x-text="selected?.floor || '—'"></dd></div>
                    <div><dt class="text-ink-500">Bed type</dt><dd class="mt-1 font-medium text-ink-900" x-text="selected?.type || '—'"></dd></div>
                    <div><dt class="text-ink-500">Admission</dt><dd class="mt-1 font-medium text-ink-900 tabular-nums" x-text="selected?.admission || '—'"></dd></div>
                    <div class="sm:col-span-2"><dt class="text-ink-500">Patient</dt><dd class="mt-1 font-medium text-ink-900" x-text="selected?.patient ? (selected.patient + (selected.uhid ? ' (' + selected.uhid + ')' : '')) : 'No active allotment'"></dd></div>
                </dl>
            </div>
            <div class="flex justify-end border-t border-ink-100 px-6 py-4">
                <button type="button" class="ui-btn-secondary" x-on:click="$dispatch('close')">Close</button>
            </div>
        </x-modal>
    </div>
</x-app-layout>
