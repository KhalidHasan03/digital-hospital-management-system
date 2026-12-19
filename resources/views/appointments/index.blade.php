<x-app-layout>
    <x-slot name="header">
        <div class="min-w-0">
            <div class="mb-1 flex items-center gap-2 text-xs font-medium text-ink-500">
                <span>Clinical</span><span aria-hidden="true">/</span><span class="text-brand-700">Appointments</span>
            </div>
            <h1 class="truncate text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">Appointments</h1>
        </div>
    </x-slot>

    <div class="space-y-5">
        @if(session('status'))
            <x-ui.banner tone="success" class="flex items-center gap-2">
                <x-icons.check class="inline-block h-4 w-4 text-success" />{{ session('status') }}
            </x-ui.banner>
        @endif

        <section class="ui-card p-4 sm:p-5" aria-label="Filter appointments">
            <form method="GET" class="grid grid-cols-1 gap-3 sm:grid-cols-[minmax(10rem,0.8fr)_minmax(14rem,1.2fr)_auto_auto] sm:items-end">
                <div>
                    <label for="appointment-date" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-ink-500">Date</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-ink-400"><x-icons.calendar class="h-4 w-4" /></span>
                        <input id="appointment-date" type="date" name="date" value="{{ $date }}" class="ui-input h-10 rounded-lg pl-9 pr-3 text-sm" />
                    </div>
                </div>
                <div>
                    <label for="appointment-doctor" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-ink-500">Doctor</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-ink-400"><x-icons.users class="h-4 w-4" /></span>
                        <select id="appointment-doctor" name="doctor_id" class="ui-input ui-select-custom h-10 appearance-none rounded-lg pl-9 pr-10 text-sm">
                            <option value="">All doctors</option>
                            @foreach($doctors as $d)
                                <option value="{{ $d->id }}" @selected($doctor == $d->id)>{{ $d->name }}</option>
                            @endforeach
                        </select>
                        <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-ink-400"><x-icons.chevron-down class="h-4 w-4" /></span>
                    </div>
                </div>
                <button type="submit" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-brand-700 px-4 text-sm font-semibold text-white shadow-card transition hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
                    <x-icons.search class="h-4 w-4" />Filter
                </button>
                <a href="{{ route('appointments.index') }}" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg border border-ink-200 bg-white px-4 text-sm font-semibold text-ink-600 transition hover:border-ink-300 hover:bg-canvas focus:outline-none focus:ring-2 focus:ring-brand-500/30">
                    <x-icons.close class="h-4 w-4" />Reset
                </a>
            </form>
        </section>

        <section class="ui-card overflow-hidden" aria-label="Appointment records">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-ink-200 px-4 py-3 sm:px-5">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-brand-50 text-brand-700"><x-icons.calendar-check class="h-[18px] w-[18px]" /></span>
                    <div>
                        <h2 class="text-sm font-semibold text-ink-900">Appointment register</h2>
                        <p class="text-xs text-ink-500">Scheduled patient visits</p>
                    </div>
                </div>
                <span class="text-xs font-medium text-ink-500">{{ $appointments->total() }} records</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-[900px] w-full text-sm">
                    <thead class="bg-slate-50/80 text-[11px] uppercase tracking-wider text-ink-500">
                        <tr class="border-b border-ink-200 text-left">
                            <th scope="col" class="px-4 py-3 font-semibold">Appointment</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Date / Time</th>
                            <th scope="col" class="px-4 py-3 text-right font-semibold">Token</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Patient</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Doctor</th>
                            <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                            <th scope="col" class="px-4 py-3 text-right font-semibold">Due</th>
                            <th scope="col" class="px-4 py-3"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink-200/80">
                        @forelse($appointments as $a)
                            @php
                                $statusStyle = match (strtolower((string) $a->status)) {
                                    'confirmed', 'completed', 'done' => 'bg-success/10 text-success ring-success/20',
                                    'cancelled', 'canceled' => 'bg-danger/10 text-danger ring-danger/20',
                                    'pending', 'scheduled' => 'bg-warning/10 text-warning ring-warning/20',
                                    default => 'bg-ink-100 text-ink-600 ring-ink-200',
                                };
                            @endphp
                            <tr class="transition-colors hover:bg-brand-50/40">
                                <td class="whitespace-nowrap px-4 py-3 font-semibold text-ink-900">{{ $a->appointment_no }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-ink-600"><span class="tabular-nums">{{ optional($a->appointment_date)->format('Y-m-d') }}</span><span class="ml-1.5 text-ink-400 tabular-nums">{{ $a->start_time }}</span></td>
                                <td class="px-4 py-3 text-right font-medium text-ink-700 tabular-nums">{{ $a->queue_token }}</td>
                                <td class="px-4 py-3 font-medium text-ink-800">{{ $a->patient?->name }}</td>
                                <td class="px-4 py-3 text-ink-600">{{ $a->doctor?->name }}</td>
                                <td class="px-4 py-3"><span class="inline-flex whitespace-nowrap rounded-full px-2.5 py-1 text-[11px] font-semibold capitalize ring-1 ring-inset {{ $statusStyle }}">{{ $a->status }}</span></td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-medium text-ink-800 tabular-nums">{{ $a->invoice ? number_format((float) $a->invoice->due_amount, 2) : '-' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right"><a class="inline-flex h-8 items-center gap-1.5 rounded-md px-2.5 text-xs font-semibold text-brand-700 transition hover:bg-brand-50 hover:text-brand-900 focus:outline-none focus:ring-2 focus:ring-brand-500/30" href="{{ route('appointments.show', $a) }}">View<span aria-hidden="true">→</span></a></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-8">
                                    <x-ui.empty-state title="No appointments found" description="Try changing the date or doctor filters.">
                                        <x-slot name="icon"><x-icons.calendar-check class="h-5 w-5" /></x-slot>
                                    </x-ui.empty-state>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($appointments->hasPages())
                <div class="border-t border-ink-200 px-4 py-3 sm:px-5">{{ $appointments->links() }}</div>
            @endif
        </section>
    </div>
</x-app-layout>
