<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">New IPD Admission</h2></x-slot>
    <div class="py-6"><div class="max-w-3xl mx-auto sm:px-6 lg:px-8"><div class="bg-white p-6 shadow-sm rounded">
        @if($errors->any())<div class="mb-4 p-3 bg-red-100 text-red-800 rounded"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
        <form method="POST" action="{{ route('ipd.admissions.store') }}" class="grid grid-cols-2 gap-4">@csrf
            <label class="col-span-2">Patient*<select name="patient_id" id="patient_id" class="border rounded w-full p-2" required><option value="">Select</option>@foreach($patients as $p)<option value="{{$p->id}}" @selected(old('patient_id',$selectedPatient)==$p->id)>{{$p->patient_no}} - {{$p->name}}</option>@endforeach</select></label>
            <label>Doctor*<select name="doctor_id" class="border rounded w-full p-2" required><option value="">Select</option>@foreach($doctors as $d)<option value="{{$d->id}}" @selected(old('doctor_id')==$d->id)>{{$d->name}}</option>@endforeach</select></label>
            <label>Bed*<select name="bed_id" class="border rounded w-full p-2" required><option value="">Select available bed</option>@foreach($beds as $b)<option value="{{$b->id}}" @selected(old('bed_id')==$b->id)>{{$b->name}} ({{ $b->bedGroup?->name }})</option>@endforeach</select></label>
            <label>Admission At<input type="datetime-local" name="admission_at" value="{{ old('admission_at', now()->format('Y-m-d\TH:i')) }}" class="border rounded w-full p-2"></label>
            <label>Admission Type<input name="admission_type" value="{{ old('admission_type','planned') }}" class="border rounded w-full p-2"></label>
            <label class="col-span-2">Case (open/reuse) <span class="text-xs text-gray-500">leave blank to auto-open/reuse open IPD case</span>
                <select name="case_reference_id" id="case_reference_id" class="border rounded w-full p-2">
                    <option value="">Auto (open/reuse)</option>
                    @foreach($openCases as $c)<option value="{{$c->id}}" @selected(old('case_reference_id')==$c->id)>{{$c->case_no}} ({{$c->type}} {{$c->opened_at?->format('Y-m-d')}})</option>@endforeach
                </select>
            </label>
            <label class="col-span-2">Admission Reason<textarea name="admission_reason" class="border rounded w-full p-2">{{ old('admission_reason') }}</textarea></label>
            <label class="col-span-2">Diagnosis<textarea name="diagnosis" class="border rounded w-full p-2">{{ old('diagnosis') }}</textarea></label>
            <label class="col-span-2">Notes<textarea name="notes" class="border rounded w-full p-2">{{ old('notes') }}</textarea></label>
            <div class="col-span-2"><button class="px-4 py-2 bg-indigo-600 text-white rounded">Admit</button></div>
        </form>
    </div></div></div>
    <script>
        document.getElementById('patient_id')?.addEventListener('change', async (e) => {
            const id = e.target.value; const sel = document.getElementById('case_reference_id');
            sel.innerHTML = '<option value="">Auto (open/reuse)</option>'; if(!id) return;
            const res = await fetch(`{{ route('cases.open') }}?patient_id=${id}`); const data = await res.json();
            data.forEach(c => { const o=document.createElement('option'); o.value=c.id; o.textContent=`${c.case_no} (${c.type} ${c.opened_at||''})`; sel.appendChild(o); });
        });
    </script>
</x-app-layout>
