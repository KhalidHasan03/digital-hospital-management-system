<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="ui-kicker">Clinical / OPD</p>
                <div class="mt-1 flex flex-wrap items-center gap-2">
                    <h1 class="text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">OPD Visit {{ $visit->opd_no }}</h1>
                    <x-ui.status-pill :status="(string) $visit->status" :label="str($visit->status ?: 'unknown')->replace('_',' ')->title()" />
                </div>
                <p class="mt-1 text-sm text-ink-500">Visit summary, checkups, and prescriptions.</p>
            </div>
            <a href="{{ route('opd.visits.index') }}" class="ui-btn-secondary">Back</a>
        </div>
    </x-slot>

    <div class="space-y-4">
        @if(session('status'))
            <x-ui.banner tone="success">{{ session('status') }}</x-ui.banner>
        @endif

        @if($errors->any())
            <x-ui.banner tone="danger">
                <p class="font-semibold">Please correct the highlighted fields.</p>
                <ul class="mt-1 list-disc pl-5">
                    @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                </ul>
            </x-ui.banner>
        @endif

        <section class="ui-card">
            <div class="ui-card-header">
                <div>
                    <h2 class="text-base font-semibold text-ink-900">Visit details</h2>
                    <p class="mt-1 text-sm text-ink-500">Patient, doctor, and linked clinical records.</p>
                </div>
            </div>
            <div class="ui-card-body">
                <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">OPD No</dt>
                        <dd class="mt-1.5 text-sm font-semibold text-ink-900 tabular-nums">{{ $visit->opd_no }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Status</dt>
                        <dd class="mt-1.5"><x-ui.status-pill :status="(string) $visit->status" :label="str($visit->status ?: 'unknown')->replace('_',' ')->title()" /></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Patient</dt>
                        <dd class="mt-1.5 text-sm text-ink-900">
                            {{ $visit->patient?->name ?: '—' }}
                            @if($visit->patient?->patient_no)<span class="text-ink-500 tabular-nums">({{ $visit->patient?->patient_no }})</span>@endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Doctor</dt>
                        <dd class="mt-1.5 text-sm text-ink-900">{{ $visit->doctor?->name ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Visit At</dt>
                        <dd class="mt-1.5 text-sm text-ink-900 tabular-nums">{{ optional($visit->visit_at)->format('Y-m-d H:i') ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Fee</dt>
                        <dd class="mt-1.5 text-sm font-semibold text-ink-900 tabular-nums">{{ number_format((float)$visit->consultation_fee,2) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Appointment</dt>
                        <dd class="mt-1.5 text-sm text-ink-900 tabular-nums">{{ $visit->appointment?->appointment_no ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Invoice</dt>
                        <dd class="mt-1.5 text-sm text-ink-900 tabular-nums">{{ $visit->invoice?->invoice_no ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Case</dt>
                        <dd class="mt-1.5 text-sm text-ink-900">{{ $visit->caseReference?->case_no ?? '-' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Symptoms</dt>
                        <dd class="mt-1.5 text-sm text-ink-900">{{ $visit->symptoms ?: '—' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Notes</dt>
                        <dd class="mt-1.5 text-sm text-ink-900">{{ $visit->notes ?: '—' }}</dd>
                    </div>
                </dl>
            </div>
        </section>

        <section class="ui-card">
            <div class="ui-card-header">
                <div>
                    <h2 class="text-base font-semibold text-ink-900">Add Checkup (Vitals)</h2>
                    <p class="mt-1 text-sm text-ink-500">Record vitals, findings, and follow-up advice.</p>
                </div>
            </div>
            <div class="ui-card-body">
                @can('opd.add')
                    <form method="POST" action="{{ route('opd.visits.checkups.store',$visit) }}" class="grid grid-cols-1 gap-x-5 gap-y-4 md:grid-cols-3">@csrf
                        <label class="ui-label">Height (cm)
                            <input name="height_cm" type="number" step="0.01" class="ui-input mt-1.5 h-10 text-sm tabular-nums">
                        </label>
                        <label class="ui-label">Weight (kg)
                            <input name="weight_kg" type="number" step="0.01" class="ui-input mt-1.5 h-10 text-sm tabular-nums">
                        </label>
                        <label class="ui-label">BP
                            <input name="bp" class="ui-input mt-1.5 h-10 text-sm tabular-nums" placeholder="120/80">
                        </label>
                        <label class="ui-label">Pulse
                            <input name="pulse" class="ui-input mt-1.5 h-10 text-sm tabular-nums">
                        </label>
                        <label class="ui-label">Temperature
                            <input name="temperature" type="number" step="0.01" class="ui-input mt-1.5 h-10 text-sm tabular-nums">
                        </label>
                        <label class="ui-label">Next Visit
                            <input type="date" name="next_visit_date" class="ui-input mt-1.5 h-10 text-sm tabular-nums">
                        </label>
                        <label class="ui-label md:col-span-3">Symptoms
                            <textarea name="symptoms" class="ui-input mt-1.5 text-sm"></textarea>
                        </label>
                        <label class="ui-label md:col-span-3">Findings
                            <textarea name="findings" class="ui-input mt-1.5 text-sm"></textarea>
                        </label>
                        <label class="ui-label md:col-span-3">Advice
                            <textarea name="advice" class="ui-input mt-1.5 text-sm"></textarea>
                        </label>
                        <div class="md:col-span-3"><button class="ui-btn-primary">Save Checkup</button></div>
                    </form>
                @endcan

                <div class="mt-5 ui-table-wrap rounded-lg border border-ink-200">
                    <table class="ui-table">
                        <thead>
                            <tr>
                                <th scope="col" class="ui-th">Checkup</th>
                                <th scope="col" class="ui-th">Vitals</th>
                                <th scope="col" class="ui-th">Findings</th>
                                <th scope="col" class="ui-th">Advice</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ink-100 bg-white">
                            @forelse($visit->checkups as $c)
                                <tr>
                                    <td class="ui-td whitespace-nowrap font-semibold text-ink-900 tabular-nums">{{ $c->checkup_no }}</td>
                                    <td class="ui-td whitespace-nowrap tabular-nums">H:{{ $c->height_cm }} W:{{ $c->weight_kg }} BP:{{ $c->bp }} P:{{ $c->pulse }} T:{{ $c->temperature }}</td>
                                    <td class="ui-td">{{ $c->findings ?: '—' }}</td>
                                    <td class="ui-td">{{ $c->advice ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-10">
                                        <x-ui.empty-state title="No checkups recorded" description="Vitals and clinical observations will appear here." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section class="ui-card">
            <div class="ui-card-header">
                <div>
                    <h2 class="text-base font-semibold text-ink-900">Prescription</h2>
                    <p class="mt-1 text-sm text-ink-500">Medicines issued during this visit.</p>
                </div>
            </div>
            <div class="ui-card-body space-y-5">
                @can('opd.add')
                    <form method="POST" action="{{ route('opd.visits.prescriptions.store',$visit) }}" class="space-y-4">@csrf
                        <div class="grid grid-cols-1 gap-x-5 gap-y-4 md:grid-cols-2">
                            <label class="ui-label">Date
                                <input type="date" name="prescription_date" value="{{ now()->toDateString() }}" class="ui-input mt-1.5 h-11 text-sm tabular-nums">
                            </label>
                            <label class="ui-label">Notes
                                <input name="notes" class="ui-input mt-1.5 h-11 text-sm">
                            </label>
                        </div>
                        <div class="ui-table-wrap rounded-lg border border-ink-200">
                            <table class="ui-table">
                                <thead>
                                    <tr>
                                        <th scope="col" class="ui-th">Medicine</th>
                                        <th scope="col" class="ui-th">Dose</th>
                                        <th scope="col" class="ui-th">Frequency</th>
                                        <th scope="col" class="ui-th">Duration</th>
                                        <th scope="col" class="ui-th">Instruction</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-ink-100 bg-white">
                                    @for($i=0;$i<4;$i++)
                                        <tr>
                                            <td class="ui-td"><input name="items[{{$i}}][medicine_name]" class="ui-input h-10 text-sm" placeholder="Medicine name"></td>
                                            <td class="ui-td"><input name="items[{{$i}}][dose]" class="ui-input h-10 text-sm"></td>
                                            <td class="ui-td"><input name="items[{{$i}}][frequency]" class="ui-input h-10 text-sm"></td>
                                            <td class="ui-td"><input name="items[{{$i}}][duration]" class="ui-input h-10 text-sm"></td>
                                            <td class="ui-td"><input name="items[{{$i}}][instruction]" class="ui-input h-10 text-sm"></td>
                                        </tr>
                                    @endfor
                                </tbody>
                            </table>
                        </div>
                        <button class="ui-btn-primary">Save Prescription</button>
                    </form>
                @endcan

                <div class="space-y-3">
                    @forelse($visit->prescriptions as $rx)
                        <div class="overflow-hidden rounded-xl border border-ink-200">
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-ink-200 px-4 py-3">
                                <div class="text-sm text-ink-600">
                                    <span class="font-semibold text-ink-900">{{ $rx->prescription_no }}</span>
                                    ({{ optional($rx->prescription_date)->format('Y-m-d') }}) - {{ $rx->doctor?->name ?: '—' }}
                                </div>
                                <div class="flex flex-wrap items-center gap-2 text-sm">
                                    <a class="ui-btn-secondary h-8 px-3 text-xs" href="{{ route('opd.visits.prescriptions.print', [$visit, $rx]) }}">Print</a>
                                    <a class="ui-btn-secondary h-8 px-3 text-xs" href="{{ route('opd.visits.prescriptions.pdf', [$visit, $rx]) }}">PDF</a>
                                </div>
                            </div>
                            <div class="ui-table-wrap">
                                <table class="ui-table">
                                    <thead>
                                        <tr>
                                            <th scope="col" class="ui-th">Medicine</th>
                                            <th scope="col" class="ui-th">Dose</th>
                                            <th scope="col" class="ui-th">Freq</th>
                                            <th scope="col" class="ui-th">Duration</th>
                                            <th scope="col" class="ui-th">Instruction</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-ink-100 bg-white">
                                        @forelse($rx->items as $item)
                                            <tr>
                                                <td class="ui-td">{{ $item->medicine_name ?: '—' }}</td>
                                                <td class="ui-td">{{ $item->dose ?: '—' }}</td>
                                                <td class="ui-td">{{ $item->frequency ?: '—' }}</td>
                                                <td class="ui-td">{{ $item->duration ?: '—' }}</td>
                                                <td class="ui-td">{{ $item->instruction ?: '—' }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="px-5 py-10">
                                                    <x-ui.empty-state title="No prescription items" description="Medicine lines will appear here once added." />
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @empty
                        <x-ui.empty-state title="No prescriptions recorded" description="Prescriptions will appear here once saved." />
                    @endforelse
                </div>
            </div>
        </section>
    </div>
</x-app-layout>
