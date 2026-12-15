<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">New Pharmacy Sale</h2></x-slot>
    <div class="py-6"><div class="max-w-6xl mx-auto sm:px-6 lg:px-8"><div class="bg-white p-6 shadow-sm rounded">
        @if($errors->any())<div class="mb-4 p-3 bg-red-100 text-red-800 rounded"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
        <form method="GET" action="{{ route('pharmacy.sales.create') }}" class="mb-4 grid grid-cols-3 gap-4 items-end">
            <label>Patient (load cases/prescriptions)
                <select name="patient_id" class="border rounded w-full p-2" onchange="this.form.submit()">
                    <option value="">Select</option>
                    @foreach($patients as $p)<option value="{{$p->id}}" @selected($selectedPatient==$p->id)>{{$p->patient_no}} - {{$p->name}}</option>@endforeach
                </select>
            </label>
            <label>Prescription
                <select name="prescription_id" class="border rounded w-full p-2" onchange="this.form.submit()">
                    <option value="">None</option>
                    @foreach($prescriptions as $pr)<option value="{{$pr->id}}" @selected($selectedPrescription==$pr->id)>{{$pr->prescription_no}} ({{ $pr->prescription_date?->format('Y-m-d') }})</option>@endforeach
                </select>
            </label>
            <div class="text-sm text-gray-600">Select patient/prescription to preload options, then complete sale below.</div>
        </form>

        @if($selectedPrescription && $prescriptions->where('id',$selectedPrescription)->first())
            @php $pr = $prescriptions->where('id',$selectedPrescription)->first(); @endphp
            <div class="mb-4 p-3 bg-blue-50 rounded text-sm">
                <div class="font-semibold mb-1">Prescription items</div>
                <ul class="list-disc ml-5">@foreach($pr->items as $it)<li>{{ $it->medicine_name }} {{ $it->dose }} {{ $it->frequency }} {{ $it->duration }} {{ $it->instruction }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="POST" action="{{ route('pharmacy.sales.store') }}" class="space-y-4">@csrf
            <div class="grid grid-cols-3 gap-4">
                <label>Patient*<select name="patient_id" id="patient_id" class="border rounded w-full p-2" required><option value="">Select</option>@foreach($patients as $p)<option value="{{$p->id}}" @selected(old('patient_id',$selectedPatient)==$p->id)>{{$p->patient_no}} - {{$p->name}}</option>@endforeach</select></label>
                <label>Doctor<select name="doctor_id" class="border rounded w-full p-2"><option value="">-</option>@foreach($doctors as $d)<option value="{{$d->id}}" @selected(old('doctor_id', optional($prescriptions->firstWhere('id',$selectedPrescription))->doctor_id)==$d->id)>{{$d->name}}</option>@endforeach</select></label>
                <label>Sale Date*<input type="date" name="sale_date" value="{{ old('sale_date', now()->toDateString()) }}" class="border rounded w-full p-2" required></label>
                <label>Case (open/reuse) <span class="text-xs text-gray-500">optional</span>
                    <select name="case_reference_id" id="case_reference_id" class="border rounded w-full p-2">
                        <option value="">None</option>
                        @foreach($openCases as $c)<option value="{{$c->id}}" @selected(old('case_reference_id', optional($prescriptions->firstWhere('id',$selectedPrescription))->case_reference_id)==$c->id)>{{$c->case_no}} ({{$c->type}} {{$c->opened_at?->format('Y-m-d')}})</option>@endforeach
                    </select>
                </label>
                <label>Prescription<select name="prescription_id" class="border rounded w-full p-2"><option value="">None</option>@foreach($prescriptions as $pr)<option value="{{$pr->id}}" @selected(old('prescription_id',$selectedPrescription)==$pr->id)>{{$pr->prescription_no}}</option>@endforeach</select></label>
                <label>Discount %<input type="number" step="0.01" min="0" max="100" name="discount_percent" value="{{ old('discount_percent',0) }}" class="border rounded w-full p-2"></label>
            </div>
            <div>
                <h3 class="font-semibold mb-2">Items</h3>
                <table class="min-w-full text-sm">
                    <thead><tr class="border-b"><th class="p-2 text-left">Batch / Medicine</th><th class="p-2">Qty</th><th class="p-2">Unit Price</th></tr></thead>
                    <tbody>
                    @php
                        $prefill = [];
                        if ($selectedPrescription && ($prSel = $prescriptions->firstWhere('id',$selectedPrescription))) {
                            foreach ($prSel->items as $it) {
                                $match = $batches->first(fn($b) => strtolower($b->medicine?->name ?? '') === strtolower($it->medicine_name) || str_contains(strtolower($b->medicine?->name ?? ''), strtolower($it->medicine_name)));
                                if ($match) $prefill[] = ['batch_id'=>$match->id,'price'=>$match->sale_price,'qty'=>1];
                            }
                        }
                    @endphp
                    @for($i=0;$i<8;$i++)
                        @php $p = $prefill[$i] ?? null; @endphp
                        <tr class="border-b">
                            <td class="p-2">
                                <select name="items[{{$i}}][medicine_batch_id]" class="border rounded p-2 w-full batch-select" data-index="{{$i}}">
                                    <option value="">-</option>
                                    @foreach($batches as $b)
                                        @php $avail = (float)$b->stock_qty - (float)$b->sold_qty; @endphp
                                        <option value="{{$b->id}}" data-price="{{$b->sale_price}}" @selected(old("items.$i.medicine_batch_id", $p['batch_id'] ?? null)==$b->id)>
                                            {{ $b->medicine?->name }} | {{ $b->batch_no }} | Avail: {{ number_format($avail,2) }} | {{ number_format((float)$b->sale_price,2) }}
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="p-2"><input name="items[{{$i}}][quantity]" type="number" step="0.01" min="0" value="{{ old("items.$i.quantity", $p['qty'] ?? '') }}" class="border rounded p-2 w-28"></td>
                            <td class="p-2"><input name="items[{{$i}}][unit_price]" id="price-{{$i}}" type="number" step="0.01" min="0" value="{{ old("items.$i.unit_price", $p['price'] ?? '') }}" class="border rounded p-2 w-32"></td>
                        </tr>
                    @endfor
                    </tbody>
                </table>
                <p class="text-xs text-gray-600 mt-2">Stock is reduced on save. Only active batches with available stock are listed. Prescription items are prefilled by medicine-name match when possible.</p>
            </div>
            <label class="block">Notes<textarea name="notes" class="border rounded w-full p-2">{{ old('notes') }}</textarea></label>
            <button class="px-4 py-2 bg-indigo-600 text-white rounded">Create Sale</button>
        </form>
    </div></div></div>
    <script>
        document.querySelectorAll('.batch-select').forEach(sel => {
            sel.addEventListener('change', e => {
                const opt = e.target.selectedOptions[0];
                const idx = e.target.dataset.index;
                const price = document.getElementById('price-' + idx);
                if (opt && opt.dataset.price && price && !price.value) price.value = opt.dataset.price;
            });
        });
        document.getElementById('patient_id')?.addEventListener('change', async (e) => {
            const id = e.target.value; const sel = document.getElementById('case_reference_id');
            sel.innerHTML = '<option value="">None</option>'; if(!id) return;
            const res = await fetch(`{{ route('cases.open') }}?patient_id=${id}`); const data = await res.json();
            data.forEach(c => { const o=document.createElement('option'); o.value=c.id; o.textContent=`${c.case_no} (${c.type} ${c.opened_at||''})`; sel.appendChild(o); });
        });
    </script>
</x-app-layout>
