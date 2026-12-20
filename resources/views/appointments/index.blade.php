<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="mb-1 flex items-center gap-2 text-xs font-medium text-ink-500">
                    <span>Clinical</span><span aria-hidden="true">/</span><span class="text-brand-700">Appointments</span>
                </div>
                <h1 class="truncate text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">Appointments</h1>
                <p class="mt-1 text-sm text-ink-500">Schedule, filter, and track patient visits.</p>
            </div>
            @can('appointments.add')
                <button type="button" class="ui-btn-primary no-print" @click="$dispatch('open-modal', 'add-appointment')">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 5v14m7-7H5"/></svg>
                    <span>Add Appointment</span>
                </button>
            @endcan
        </div>
    </x-slot>

    <div class="space-y-5" x-data="{ }" x-init="@if($errors->any() && auth()->user()?->can('appointments.add')) $dispatch('open-modal', 'add-appointment') @endif">
        @if(session('status'))
            <div class="rounded-xl border border-success-ring bg-success-soft px-4 py-3 text-sm text-success flex items-center gap-2">
                <x-icons.check class="h-4 w-4" />
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <section class="ui-card p-4 sm:p-5" aria-label="Filter appointments">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-ink-200 pb-4 mb-4">
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('appointments.index') }}" class="inline-flex items-center gap-2 rounded-lg border px-3 py-2 text-sm font-semibold {{ !$date && !$doctor ? 'border-brand-200 bg-brand-50 text-brand-800' : 'border-ink-200 bg-white text-ink-600 hover:bg-slate-50' }}">
                        <span>All Appointments</span>
                        <span class="ui-pill {{ !$date && !$doctor ? 'ui-pill-info' : 'ui-pill-neutral' }} tabular-nums">{{ $appointments->total() }}</span>
                    </a>
                    @if($date || $doctor)
                        <span class="ui-pill ui-pill-warning">Filtered</span>
                    @endif
                </div>
                <p class="text-xs text-ink-500">Showing <span class="font-semibold text-ink-700 tabular-nums">{{ $appointments->firstItem() ?? 0 }}-{{ $appointments->lastItem() ?? 0 }}</span> of <span class="font-semibold text-ink-700 tabular-nums">{{ $appointments->total() }}</span></p>
            </div>
            <form method="GET" class="grid grid-cols-1 gap-3 sm:grid-cols-[minmax(10rem,0.8fr)_minmax(14rem,1.2fr)_auto_auto] sm:items-end">
                <div>
                    <label for="appointment-date" class="ui-label">Date</label>
                    <div class="relative mt-1.5">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-ink-400"><x-icons.calendar class="h-4 w-4" /></span>
                        <input id="appointment-date" type="date" name="date" value="{{ $date }}" class="ui-input h-10 pl-9 pr-3 text-sm" />
                    </div>
                </div>
                <div>
                    <label for="appointment-doctor" class="ui-label">Doctor</label>
                    <div class="relative mt-1.5">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-ink-400"><x-icons.users class="h-4 w-4" /></span>
                        <select id="appointment-doctor" name="doctor_id" class="ui-input ui-select-custom h-10 appearance-none pl-9 pr-10 text-sm">
                            <option value="">All doctors</option>
                            @foreach($doctors as $d)
                                <option value="{{ $d->id }}" @selected((string) $doctor === (string) $d->id)>{{ $d->name }}</option>
                            @endforeach
                        </select>
                        <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-ink-400"><x-icons.chevron-down class="h-4 w-4" /></span>
                    </div>
                </div>
                <button type="submit" class="ui-btn-primary h-10">
                    <x-icons.search class="h-4 w-4" />Filter
                </button>
                <a href="{{ route('appointments.index') }}" class="ui-btn-secondary h-10">
                    <x-icons.close class="h-4 w-4" />Reset
                </a>
            </form>
        </section>

        <section class="ui-card overflow-hidden" aria-label="Appointment records">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-ink-200 px-4 py-3 sm:px-5">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-brand-50 text-brand-700 ring-1 ring-brand-100"><x-icons.calendar-check class="h-4 w-4" /></span>
                    <div>
                        <h2 class="text-sm font-semibold text-ink-900">Appointment register</h2>
                        <p class="text-xs text-ink-500">Scheduled patient visits and billing status.</p>
                    </div>
                </div>
                <span class="ui-pill ui-pill-neutral tabular-nums">{{ $appointments->total() }} records</span>
            </div>
            <div class="ui-table-wrap">
                <table class="ui-table min-w-[960px]">
                    <thead>
                        <tr>
                            <th scope="col" class="ui-th">Appointment</th>
                            <th scope="col" class="ui-th">Date / Time</th>
                            <th scope="col" class="ui-th text-right">Token</th>
                            <th scope="col" class="ui-th">Patient</th>
                            <th scope="col" class="ui-th">Doctor</th>
                            <th scope="col" class="ui-th">Status</th>
                            <th scope="col" class="ui-th text-right">Due</th>
                            <th scope="col" class="ui-th text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink-100 bg-white">
                        @forelse($appointments as $a)
                            @php
                                $status = strtolower((string) $a->status);
                                $statusLabel = ucfirst($status ?: 'unknown');
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="ui-td whitespace-nowrap font-semibold text-ink-900">{{ $a->appointment_no }}</td>
                                <td class="ui-td whitespace-nowrap text-ink-600">
                                    <span class="tabular-nums">{{ optional($a->appointment_date)->format('Y-m-d') ?: '—' }}</span>
                                    <span class="ml-1.5 text-ink-400 tabular-nums">{{ $a->start_time ?: '—' }}</span>
                                </td>
                                <td class="ui-td text-right font-medium text-ink-700 tabular-nums">{{ $a->queue_token ?: '—' }}</td>
                                <td class="ui-td font-medium text-ink-800">{{ $a->patient?->name ?: '—' }}</td>
                                <td class="ui-td text-ink-600">{{ $a->doctor?->name ?: '—' }}</td>
                                <td class="ui-td"><x-ui.status-pill :status="$status" :label="$statusLabel" /></td>
                                <td class="ui-td whitespace-nowrap text-right font-medium text-ink-800 tabular-nums">{{ $a->invoice ? number_format((float) $a->invoice->due_amount, 2) : '—' }}</td>
                                <td class="ui-td text-right">
                                    <a class="ui-btn-ghost h-8 px-2.5 text-xs" href="{{ route('appointments.show', $a) }}">View</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-10">
                                    <x-ui.empty-state title="No appointments found" description="Try changing the date or doctor filters, or create a new appointment.">
                                        <x-slot name="icon"><x-icons.calendar-check class="h-5 w-5" /></x-slot>
                                        @can('appointments.add')
                                            <x-slot name="actions">
                                                <button type="button" class="ui-btn-primary" @click="$dispatch('open-modal', 'add-appointment')">Add Appointment</button>
                                            </x-slot>
                                        @endcan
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

    @can('appointments.add')
        <x-modal name="add-appointment" :show="$errors->any()" maxWidth="4xl" focusable>
            <div class="border-b border-ink-100 px-6 py-5 sm:px-7">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="ui-kicker">Clinical</p>
                        <h2 class="mt-1 text-lg font-semibold tracking-tight text-ink-900">Add Appointment</h2>
                        <p class="mt-1 text-sm text-ink-500">Create a new appointment without leaving the list.</p>
                    </div>
                    <button type="button" class="ui-icon-btn -mr-1" x-on:click="$dispatch('close')" aria-label="Close">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6 18 18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>
            <div class="px-6 py-5 sm:px-7 sm:py-6">
                @include('appointments.partials.form', [
                    'patients' => $patients ?? collect(),
                    'doctors' => $doctors ?? collect(),
                    'action' => route('appointments.store'),
                    'cancelHref' => null,
                    'submitLabel' => 'Create Appointment',
                ])
                <div class="mt-3 flex justify-start">
                    <a href="{{ route('appointments.create') }}" class="text-sm font-medium text-brand-700 hover:text-brand-800">Open full page form</a>
                </div>
            </div>
        </x-modal>
    @endcan
</x-app-layout>
