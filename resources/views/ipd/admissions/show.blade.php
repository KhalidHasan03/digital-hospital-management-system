<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="ui-kicker">Inpatient</p>
                <h2 class="mt-1 text-xl font-semibold text-ink-900">Admission {{ $admission->ipd_no }}</h2>
                <p class="mt-1 text-sm text-ink-500">Admission record, bed history, transfer and discharge.</p>
            </div>
            <a href="{{ route('ipd.admissions.index') }}" class="ui-btn-secondary">Back to admissions</a>
        </div>
    </x-slot>

    <div class="space-y-4">
        @if(session('status'))
            <x-ui.banner tone="success" dismissible>{{ session('status') }}</x-ui.banner>
        @endif
        @if($errors->any())
            <x-ui.banner tone="danger" title="Please fix the following:">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                </ul>
            </x-ui.banner>
        @endif

        <div class="ui-card">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Overview</p>
                    <h3 class="text-base font-semibold text-ink-900">Admission details</h3>
                </div>
                <x-ui.status-pill :status="$admission->status" />
            </div>
            <div class="ui-card-body">
                <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                    <div><dt class="text-ink-500">IPD No</dt><dd class="mt-1 font-medium text-ink-900 tabular-nums">{{ $admission->ipd_no }}</dd></div>
                    <div><dt class="text-ink-500">Status</dt><dd class="mt-1"><x-ui.status-pill :status="$admission->status" /></dd></div>
                    <div><dt class="text-ink-500">Patient</dt><dd class="mt-1 font-medium text-ink-900">{{ $admission->patient?->name }} <span class="font-normal text-ink-500">({{ $admission->patient?->patient_no }})</span></dd></div>
                    <div><dt class="text-ink-500">Doctor</dt><dd class="mt-1 text-ink-900">{{ $admission->doctor?->name ?? '—' }}</dd></div>
                    <div><dt class="text-ink-500">Case</dt><dd class="mt-1 text-ink-900">{{ $admission->caseReference?->case_no ?? '—' }}</dd></div>
                    <div><dt class="text-ink-500">Admission Type</dt><dd class="mt-1 text-ink-900">{{ $admission->admission_type ?? '—' }}</dd></div>
                    <div><dt class="text-ink-500">Admitted At</dt><dd class="mt-1 text-ink-900 tabular-nums">{{ optional($admission->admission_at)->format('Y-m-d H:i') ?? '—' }}</dd></div>
                    <div><dt class="text-ink-500">Discharged At</dt><dd class="mt-1 text-ink-900 tabular-nums">{{ optional($admission->discharge_at)->format('Y-m-d H:i') ?? '—' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-ink-500">Current Bed</dt><dd class="mt-1 text-ink-900">{{ $admission->currentBedAllotment?->bed?->name ?? '—' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-ink-500">Reason</dt><dd class="mt-1 whitespace-pre-line text-ink-900">{{ $admission->admission_reason ?: '—' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-ink-500">Diagnosis</dt><dd class="mt-1 whitespace-pre-line text-ink-900">{{ $admission->diagnosis ?: '—' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-ink-500">Discharge Summary</dt><dd class="mt-1 whitespace-pre-line text-ink-900">{{ $admission->discharge_summary ?: '—' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-ink-500">Notes</dt><dd class="mt-1 whitespace-pre-line text-ink-900">{{ $admission->notes ?: '—' }}</dd></div>
                </dl>
            </div>
        </div>

        @if($admission->status === 'admitted')
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            @can('ipd.edit')
            <div class="ui-card">
                <div class="ui-card-header">
                    <div>
                        <p class="ui-kicker">Bed management</p>
                        <h3 class="text-base font-semibold text-ink-900">Transfer Bed</h3>
                    </div>
                </div>
                <div class="ui-card-body">
                    <form method="POST" action="{{ route('ipd.admissions.transfer', $admission) }}" class="space-y-4">
                        @csrf
                        <div>
                            <label class="ui-label" for="transfer_bed_id">New Bed</label>
                            <select name="bed_id" id="transfer_bed_id" class="ui-input mt-1" required>
                                <option value="">Select available bed</option>
                                @foreach($beds as $b)
                                    <option value="{{$b->id}}">{{$b->name}}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="ui-label" for="transfer_at">Transfer At</label>
                            <input type="datetime-local" name="transfer_at" id="transfer_at" value="{{ now()->format('Y-m-d\TH:i') }}" class="ui-input mt-1">
                        </div>
                        <div>
                            <label class="ui-label" for="transfer_notes">Notes</label>
                            <input name="notes" id="transfer_notes" class="ui-input mt-1">
                        </div>
                        <button class="ui-btn-primary bg-warning text-white hover:bg-amber-600 focus:ring-warning/30">Transfer</button>
                    </form>
                </div>
            </div>

            <div class="ui-card">
                <div class="ui-card-header">
                    <div>
                        <p class="ui-kicker">Discharge</p>
                        <h3 class="text-base font-semibold text-ink-900">Discharge patient</h3>
                    </div>
                </div>
                <div class="ui-card-body">
                    <form method="POST" action="{{ route('ipd.admissions.discharge', $admission) }}" class="space-y-4">
                        @csrf
                        <div>
                            <label class="ui-label" for="discharge_at">Discharge At</label>
                            <input type="datetime-local" name="discharge_at" id="discharge_at" value="{{ now()->format('Y-m-d\TH:i') }}" class="ui-input mt-1">
                        </div>
                        <div>
                            <label class="ui-label" for="discharge_summary">Discharge Summary</label>
                            <textarea name="discharge_summary" id="discharge_summary" rows="2" class="ui-input mt-1">{{ old('discharge_summary') }}</textarea>
                        </div>
                        <div>
                            <label class="ui-label" for="discharge_notes">Notes</label>
                            <textarea name="notes" id="discharge_notes" rows="2" class="ui-input mt-1">{{ old('notes') }}</textarea>
                        </div>
                        <label class="flex items-center gap-2 text-sm text-ink-700">
                            <input type="checkbox" name="mark_deceased" value="1" class="rounded border-ink-300 text-brand-700 focus:ring-brand-500/25" />
                            <span>Mark deceased (creates death record)</span>
                        </label>
                        <button class="ui-btn-danger" onclick="return confirm('Discharge this patient?')">Discharge</button>
                    </form>
                </div>
            </div>
            @endcan
        </div>
        @endif

        <div class="ui-card overflow-hidden">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">History</p>
                    <h3 class="text-base font-semibold text-ink-900">Bed Allotment History</h3>
                </div>
            </div>
            <div class="ui-table-wrap">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th class="ui-th">Bed</th>
                            <th class="ui-th">From</th>
                            <th class="ui-th">To</th>
                            <th class="ui-th">Active</th>
                            <th class="ui-th">Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($admission->bedAllotments()->with('bed')->orderByDesc('allotted_from')->get() as $ba)
                            <tr>
                                <td class="ui-td font-medium text-ink-900">{{ $ba->bed?->name ?? '—' }}</td>
                                <td class="ui-td tabular-nums text-ink-500">{{ optional($ba->allotted_from)->format('Y-m-d H:i') ?? '—' }}</td>
                                <td class="ui-td tabular-nums text-ink-500">{{ optional($ba->allotted_to)->format('Y-m-d H:i') ?? '—' }}</td>
                                <td class="ui-td">
                                    @if($ba->is_active)
                                        <x-ui.status-pill status="active" label="Yes" />
                                    @else
                                        <x-ui.status-pill status="inactive" label="No" />
                                    @endif
                                </td>
                                <td class="ui-td">{{ $ba->notes ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8">
                                    <x-ui.empty-state title="No bed allotments" description="Bed allotment history will appear here." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
