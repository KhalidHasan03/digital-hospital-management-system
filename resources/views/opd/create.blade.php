<x-app-layout>
    <x-slot name="header">
        <div class="min-w-0">
            <p class="ui-kicker">Clinical</p>
            <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">Register OPD Visit</h1>
            <p class="mt-1 text-sm text-ink-500">Create an outpatient visit and link the relevant case.</p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-3xl">
        <section class="ui-card">
            <div class="ui-card-header">
                <div>
                    <h2 class="text-base font-semibold text-ink-900">Visit details</h2>
                    <p class="mt-1 text-sm text-ink-500">Fields marked with * are required.</p>
                </div>
            </div>
            <div class="ui-card-body space-y-5">
                @if($errors->any())
                    <x-ui.banner tone="danger">
                        <p class="font-semibold">Please correct the highlighted fields.</p>
                        <ul class="mt-1 list-disc pl-5">
                            @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                        </ul>
                    </x-ui.banner>
                @endif

                <form method="POST" action="{{ route('opd.visits.store') }}" class="grid grid-cols-1 gap-x-5 gap-y-4 md:grid-cols-2">@csrf
                    <input type="hidden" name="appointment_id" value="{{ old('appointment_id', $appointment?->id) }}">
                    @if($appointment)<x-ui.banner tone="info" class="md:col-span-2">From appointment {{ $appointment->appointment_no }} ({{ $appointment->patient?->name }} / {{ $appointment->doctor?->name }})</x-ui.banner>@endif
                    <label class="ui-label md:col-span-2">Patient*
                        <select name="patient_id" id="patient_id" class="ui-input mt-1.5 h-11 text-sm" required><option value="">Select</option>@foreach($patients as $p)<option value="{{$p->id}}" @selected(old('patient_id',$appointment?->patient_id)==$p->id)>{{$p->patient_no}} - {{$p->name}}</option>@endforeach</select>
                    </label>
                    <label class="ui-label">Doctor*
                        <select name="doctor_id" class="ui-input mt-1.5 h-11 text-sm" required><option value="">Select</option>@foreach($doctors as $d)<option value="{{$d->id}}" @selected(old('doctor_id',$appointment?->doctor_id)==$d->id)>{{$d->name}}</option>@endforeach</select>
                    </label>
                    <label class="ui-label">Visit At
                        <input type="datetime-local" name="visit_at" value="{{ old('visit_at', now()->format('Y-m-d\TH:i')) }}" class="ui-input mt-1.5 h-11 text-sm tabular-nums">
                    </label>
                    <label class="ui-label md:col-span-2">Case (open/reuse) <span class="text-xs font-normal text-ink-500">leave blank to auto-open/reuse open OPD case</span>
                        <select name="case_reference_id" id="case_reference_id" class="ui-input mt-1.5 h-11 text-sm">
                            <option value="">Auto (open/reuse)</option>
                            @foreach($openCases as $c)<option value="{{$c->id}}" @selected(old('case_reference_id')==$c->id)>{{$c->case_no}} ({{$c->type}} {{$c->opened_at?->format('Y-m-d')}})</option>@endforeach
                        </select>
                    </label>
                    <label class="ui-label">Visit Type
                        <input name="visit_type" value="{{ old('visit_type','opd') }}" class="ui-input mt-1.5 h-11 text-sm">
                    </label>
                    <label class="ui-label">Consultation Fee
                        <input type="number" step="0.01" min="0" name="consultation_fee" value="{{ old('consultation_fee',0) }}" class="ui-input mt-1.5 h-11 text-sm tabular-nums">
                    </label>
                    <label class="ui-label md:col-span-2">Symptoms
                        <textarea name="symptoms" class="ui-input mt-1.5 text-sm">{{ old('symptoms') }}</textarea>
                    </label>
                    <label class="ui-label md:col-span-2">Notes
                        <textarea name="notes" class="ui-input mt-1.5 text-sm">{{ old('notes') }}</textarea>
                    </label>
                    <div class="md:col-span-2"><button class="ui-btn-primary">Register Visit</button></div>
                </form>
            </div>
        </section>
    </div>

    <script>
        document.getElementById('patient_id')?.addEventListener('change', async (e) => {
            const id = e.target.value;
            const sel = document.getElementById('case_reference_id');
            sel.innerHTML = '<option value="">Auto (open/reuse)</option>';
            if(!id) return;
            const res = await fetch(`{{ route('cases.open') }}?patient_id=${id}`);
            const data = await res.json();
            data.forEach(c => { const o=document.createElement('option'); o.value=c.id; o.textContent=`${c.case_no} (${c.type} ${c.opened_at||''})`; sel.appendChild(o); });
        });
    </script>
</x-app-layout>
