<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="ui-kicker">Inpatient</p>
            <h2 class="mt-1 text-xl font-semibold text-ink-900">New IPD Admission</h2>
            <p class="mt-1 text-sm text-ink-500">Register a patient admission and allot an available bed.</p>
        </div>
    </x-slot>

    <div class="max-w-4xl">
        <div class="ui-card">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Admission details</p>
                    <h3 class="text-base font-semibold text-ink-900">Patient &amp; bed assignment</h3>
                </div>
                <a href="{{ route('ipd.admissions.index') }}" class="ui-btn-secondary">Back</a>
            </div>
            <div class="ui-card-body">
                @if($errors->any())
                    <div class="mb-4">
                        <x-ui.banner tone="danger" title="Please fix the following:">
                            <ul class="list-disc space-y-1 pl-5">
                                @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                            </ul>
                        </x-ui.banner>
                    </div>
                @endif

                <form method="POST" action="{{ route('ipd.admissions.store') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @csrf
                    <div class="sm:col-span-2">
                        <label class="ui-label" for="patient_id">Patient <span class="text-danger">*</span></label>
                        <select name="patient_id" id="patient_id" class="ui-input mt-1" required>
                            <option value="">Select patient</option>
                            @foreach($patients as $p)
                                <option value="{{$p->id}}" @selected(old('patient_id',$selectedPatient)==$p->id)>{{$p->patient_no}} - {{$p->name}}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="ui-label" for="doctor_id">Doctor <span class="text-danger">*</span></label>
                        <select name="doctor_id" id="doctor_id" class="ui-input mt-1" required>
                            <option value="">Select doctor</option>
                            @foreach($doctors as $d)
                                <option value="{{$d->id}}" @selected(old('doctor_id')==$d->id)>{{$d->name}}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="ui-label" for="bed_id">Bed <span class="text-danger">*</span></label>
                        <select name="bed_id" id="bed_id" class="ui-input mt-1" required>
                            <option value="">Select available bed</option>
                            @foreach($beds as $b)
                                <option value="{{$b->id}}" @selected(old('bed_id')==$b->id)>{{$b->name}} ({{ $b->bedGroup?->name }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="ui-label" for="admission_at">Admission At</label>
                        <input type="datetime-local" name="admission_at" id="admission_at" value="{{ old('admission_at', now()->format('Y-m-d\TH:i')) }}" class="ui-input mt-1">
                    </div>
                    <div>
                        <label class="ui-label" for="admission_type">Admission Type</label>
                        <input name="admission_type" id="admission_type" value="{{ old('admission_type','planned') }}" class="ui-input mt-1">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="ui-label" for="case_reference_id">Case (open/reuse) <span class="font-normal text-ink-500">— leave blank to auto-open/reuse open IPD case</span></label>
                        <select name="case_reference_id" id="case_reference_id" class="ui-input mt-1">
                            <option value="">Auto (open/reuse)</option>
                            @foreach($openCases as $c)
                                <option value="{{$c->id}}" @selected(old('case_reference_id')==$c->id)>{{$c->case_no}} ({{$c->type}} {{$c->opened_at?->format('Y-m-d')}})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="ui-label" for="admission_reason">Admission Reason</label>
                        <textarea name="admission_reason" id="admission_reason" rows="2" class="ui-input mt-1">{{ old('admission_reason') }}</textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="ui-label" for="diagnosis">Diagnosis</label>
                        <textarea name="diagnosis" id="diagnosis" rows="2" class="ui-input mt-1">{{ old('diagnosis') }}</textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="ui-label" for="notes">Notes</label>
                        <textarea name="notes" id="notes" rows="2" class="ui-input mt-1">{{ old('notes') }}</textarea>
                    </div>
                    <div class="sm:col-span-2 flex items-center gap-3 border-t border-ink-200 pt-4">
                        <button class="ui-btn-primary">Admit Patient</button>
                        <a href="{{ route('ipd.admissions.index') }}" class="ui-btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script>
        document.getElementById('patient_id')?.addEventListener('change', async (e) => {
            const id = e.target.value; const sel = document.getElementById('case_reference_id');
            sel.innerHTML = '<option value="">Auto (open/reuse)</option>'; if(!id) return;
            const res = await fetch(`{{ route('cases.open') }}?patient_id=${id}`); const data = await res.json();
            data.forEach(c => { const o=document.createElement('option'); o.value=c.id; o.textContent=`${c.case_no} (${c.type} ${c.opened_at||''})`; sel.appendChild(o); });
        });
    </script>
</x-app-layout>
