<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">New {{ ucfirst($labType) }} Bill</h2></x-slot>
    <div class="py-6"><div class="max-w-6xl mx-auto sm:px-6 lg:px-8"><div class="bg-white p-6 shadow-sm rounded">
        @if($errors->any())<div class="mb-4 p-3 bg-red-100 text-red-800 rounded"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
        <form method="GET" action="{{ route($labType.'.bills.create') }}" class="mb-4 grid grid-cols-2 gap-4">
            <label>Patient (load cases/prescriptions)
                <select name="patient_id" class="border rounded w-full p-2" onchange="this.form.submit()">
                    <option value="">Select</option>
                    @foreach($patients as $p)<option value="{{$p->id}}" @selected($selectedPatient==$p->id)>{{$p->patient_no}} - {{$p->name}}</option>@endforeach
                </select>
            </label>
        </form>
        <form method="POST" action="{{ route($labType.'.bills.store') }}" class="space-y-4">@csrf
            <div class="grid grid-cols-3 gap-4">
                <label>Patient*<select name="patient_id" class="border rounded w-full p-2" required><option value="">Select</option>@foreach($patients as $p)<option value="{{$p->id}}" @selected(old('patient_id',$selectedPatient)==$p->id)>{{$p->patient_no}} - {{$p->name}}</option>@endforeach</select></label>
                <label>Referral Doctor<select name="doctor_id" class="border rounded w-full p-2"><option value="">-</option>@foreach($doctors as $d)<option value="{{$d->id}}" @selected(old('doctor_id')==$d->id)>{{$d->name}}</option>@endforeach</select></label>
                <label>Bill Date*<input type="date" name="bill_date" value="{{ old('bill_date', now()->toDateString()) }}" class="border rounded w-full p-2" required></label>
                <label>Case<select name="case_reference_id" class="border rounded w-full p-2"><option value="">None</option>@foreach($openCases as $c)<option value="{{$c->id}}" @selected(old('case_reference_id')==$c->id)>{{$c->case_no}} ({{$c->type}})</option>@endforeach</select></label>
                <label>Prescription<select name="prescription_id" class="border rounded w-full p-2"><option value="">None</option>@foreach($prescriptions as $pr)<option value="{{$pr->id}}" @selected(old('prescription_id')==$pr->id)>{{$pr->prescription_no}}</option>@endforeach</select></label>
                <label>Discount %<input type="number" step="0.01" min="0" max="100" name="discount_percent" value="{{ old('discount_percent',0) }}" class="border rounded w-full p-2"></label>
                <label class="flex items-center gap-2"><input type="checkbox" name="tpa_enabled" value="1" @checked(old('tpa_enabled'))> TPA Enabled</label>
                <label>TPA Organization<select name="tpa_organization_id" class="border rounded w-full p-2"><option value="">-</option>@foreach($tpas as $t)<option value="{{$t->id}}" @selected(old('tpa_organization_id')==$t->id)>{{$t->name}}</option>@endforeach</select></label>
            </div>
            <div>
                <h3 class="font-semibold mb-2">Tests</h3>
                <table class="min-w-full text-sm"><thead><tr class="border-b"><th class="p-2 text-left">Test</th><th class="p-2">Price (optional override)</th></tr></thead>
                <tbody>@for($i=0;$i<8;$i++)<tr class="border-b"><td class="p-2"><select name="items[{{$i}}][lab_test_id]" class="border rounded p-2 w-full"><option value="">-</option>@foreach($tests as $t)<option value="{{$t->id}}" @selected(old("items.$i.lab_test_id")==$t->id)>{{$t->name}} ({{ number_format((float)$t->standard_charge,2) }})</option>@endforeach</select></td><td class="p-2"><input name="items[{{$i}}][price]" type="number" step="0.01" min="0" value="{{ old("items.$i.price") }}" class="border rounded p-2 w-32"></td></tr>@endfor</tbody></table>
            </div>
            <label class="block">Notes<textarea name="notes" class="border rounded w-full p-2">{{ old('notes') }}</textarea></label>
            <button class="px-4 py-2 bg-indigo-600 text-white rounded">Create Bill</button>
        </form>
    </div></div></div>
</x-app-layout>
