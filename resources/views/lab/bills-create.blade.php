<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="ui-kicker">Laboratory</p>
            <h2 class="mt-1 text-xl font-semibold text-ink-900">New {{ ucfirst($labType) }} Bill</h2>
            <p class="mt-1 text-sm text-ink-500">Create a lab bill and select tests for the patient.</p>
        </div>
    </x-slot>

    <div class="space-y-4">
        <div class="ui-card">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Bill entry</p>
                    <h3 class="text-base font-semibold text-ink-900">Patient &amp; tests</h3>
                </div>
                <a href="{{ route($labType.'.bills.index') }}" class="ui-btn-secondary">Back</a>
            </div>
            <div class="ui-card-body space-y-5">
                @if($errors->any())
                    <x-ui.banner tone="danger" title="Please fix the following:">
                        <ul class="list-disc space-y-1 pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </x-ui.banner>
                @endif

                <form method="GET" action="{{ route($labType.'.bills.create') }}" class="grid grid-cols-1 gap-4 rounded-xl border border-ink-200 bg-slate-50/60 p-4 sm:grid-cols-2 sm:items-end">
                    <div>
                        <label class="ui-label" for="prefill_patient_id">Patient (load cases/prescriptions)</label>
                        <select name="patient_id" id="prefill_patient_id" class="ui-input mt-1" onchange="this.form.submit()">
                            <option value="">Select</option>
                            @foreach($patients as $p)<option value="{{$p->id}}" @selected($selectedPatient==$p->id)>{{$p->patient_no}} - {{$p->name}}</option>@endforeach
                        </select>
                    </div>
                    <p class="text-sm text-ink-500">Select a patient to preload their open cases and prescriptions.</p>
                </form>

                <form method="POST" action="{{ route($labType.'.bills.store') }}" class="space-y-5">
                    @csrf
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div>
                            <label class="ui-label" for="patient_id">Patient <span class="text-danger">*</span></label>
                            <select name="patient_id" id="patient_id" class="ui-input mt-1" required>
                                <option value="">Select</option>
                                @foreach($patients as $p)<option value="{{$p->id}}" @selected(old('patient_id',$selectedPatient)==$p->id)>{{$p->patient_no}} - {{$p->name}}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label class="ui-label" for="doctor_id">Referral Doctor</label>
                            <select name="doctor_id" id="doctor_id" class="ui-input mt-1">
                                <option value="">—</option>
                                @foreach($doctors as $d)<option value="{{$d->id}}" @selected(old('doctor_id')==$d->id)>{{$d->name}}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label class="ui-label" for="bill_date">Bill Date <span class="text-danger">*</span></label>
                            <input type="date" name="bill_date" id="bill_date" value="{{ old('bill_date', now()->toDateString()) }}" class="ui-input mt-1" required>
                        </div>
                        <div>
                            <label class="ui-label" for="case_reference_id">Case</label>
                            <select name="case_reference_id" id="case_reference_id" class="ui-input mt-1">
                                <option value="">None</option>
                                @foreach($openCases as $c)<option value="{{$c->id}}" @selected(old('case_reference_id')==$c->id)>{{$c->case_no}} ({{$c->type}})</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label class="ui-label" for="prescription_id">Prescription</label>
                            <select name="prescription_id" id="prescription_id" class="ui-input mt-1">
                                <option value="">None</option>
                                @foreach($prescriptions as $pr)<option value="{{$pr->id}}" @selected(old('prescription_id')==$pr->id)>{{$pr->prescription_no}}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label class="ui-label" for="discount_percent">Discount %</label>
                            <input type="number" step="0.01" min="0" max="100" name="discount_percent" id="discount_percent" value="{{ old('discount_percent',0) }}" class="ui-input mt-1">
                        </div>
                        <div class="flex items-end">
                            <label class="flex items-center gap-2 pb-2 text-sm text-ink-700">
                                <input type="checkbox" name="tpa_enabled" value="1" class="rounded border-ink-300 text-brand-700 focus:ring-brand-500/25" @checked(old('tpa_enabled'))>
                                <span>TPA Enabled</span>
                            </label>
                        </div>
                        <div>
                            <label class="ui-label" for="tpa_organization_id">TPA Organization</label>
                            <select name="tpa_organization_id" id="tpa_organization_id" class="ui-input mt-1">
                                <option value="">—</option>
                                @foreach($tpas as $t)<option value="{{$t->id}}" @selected(old('tpa_organization_id')==$t->id)>{{$t->name}}</option>@endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <div class="mb-2">
                            <p class="ui-kicker">Line items</p>
                            <h4 class="text-sm font-semibold text-ink-900">Tests</h4>
                        </div>
                        <div class="ui-table-wrap rounded-xl border border-ink-200">
                            <table class="ui-table">
                                <thead>
                                    <tr>
                                        <th class="ui-th">Test</th>
                                        <th class="ui-th text-right">Price (optional override)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @for($i=0;$i<8;$i++)
                                        <tr>
                                            <td class="ui-td min-w-[320px]">
                                                <select name="items[{{$i}}][lab_test_id]" class="ui-input w-full">
                                                    <option value="">—</option>
                                                    @foreach($tests as $t)<option value="{{$t->id}}" @selected(old("items.$i.lab_test_id")==$t->id)>{{$t->name}} ({{ number_format((float)$t->standard_charge,2) }})</option>@endforeach
                                                </select>
                                            </td>
                                            <td class="ui-td">
                                                <div class="flex justify-end">
                                                    <input name="items[{{$i}}][price]" type="number" step="0.01" min="0" value="{{ old("items.$i.price") }}" class="ui-input w-36 text-right tabular-nums" placeholder="Auto">
                                                </div>
                                            </td>
                                        </tr>
                                    @endfor
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div>
                        <label class="ui-label" for="notes">Notes</label>
                        <textarea name="notes" id="notes" rows="2" class="ui-input mt-1">{{ old('notes') }}</textarea>
                    </div>
                    <div class="flex items-center gap-3 border-t border-ink-200 pt-4">
                        <button class="ui-btn-primary">Create Bill</button>
                        <a href="{{ route($labType.'.bills.index') }}" class="ui-btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
