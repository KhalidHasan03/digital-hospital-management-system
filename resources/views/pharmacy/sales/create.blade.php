<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="ui-kicker">Pharmacy</p>
            <h2 class="mt-1 text-xl font-semibold text-ink-900">New Pharmacy Sale</h2>
            <p class="mt-1 text-sm text-ink-500">Dispense medicines against a patient, case, or prescription.</p>
        </div>
    </x-slot>

    <div class="space-y-4">
        <div class="ui-card">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Sale entry</p>
                    <h3 class="text-base font-semibold text-ink-900">Patient &amp; items</h3>
                </div>
                <a href="{{ route('pharmacy.sales.index') }}" class="ui-btn-secondary">Back</a>
            </div>
            <div class="ui-card-body space-y-5">
                @if($errors->any())
                    <x-ui.banner tone="danger" title="Please fix the following:">
                        <ul class="list-disc space-y-1 pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </x-ui.banner>
                @endif

                <form method="GET" action="{{ route('pharmacy.sales.create') }}" class="grid grid-cols-1 gap-4 rounded-xl border border-ink-200 bg-slate-50/60 p-4 sm:grid-cols-3 sm:items-end">
                    <div>
                        <label class="ui-label" for="prefill_patient_id">Patient (load cases/prescriptions)</label>
                        <select name="patient_id" id="prefill_patient_id" class="ui-input mt-1" onchange="this.form.submit()">
                            <option value="">Select</option>
                            @foreach($patients as $p)<option value="{{$p->id}}" @selected($selectedPatient==$p->id)>{{$p->patient_no}} - {{$p->name}}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="ui-label" for="prefill_prescription_id">Prescription</label>
                        <select name="prescription_id" id="prefill_prescription_id" class="ui-input mt-1" onchange="this.form.submit()">
                            <option value="">None</option>
                            @foreach($prescriptions as $pr)<option value="{{$pr->id}}" @selected($selectedPrescription==$pr->id)>{{$pr->prescription_no}} ({{ $pr->prescription_date?->format('Y-m-d') }})</option>@endforeach
                        </select>
                    </div>
                    <p class="text-sm text-ink-500">Select patient/prescription to preload options, then complete sale below.</p>
                </form>

                @if($selectedPrescription && $prescriptions->where('id',$selectedPrescription)->first())
                    @php $pr = $prescriptions->where('id',$selectedPrescription)->first(); @endphp
                    <div class="rounded-xl border border-info/20 bg-info-soft/40 p-4 text-sm">
                        <p class="font-semibold text-ink-900">Prescription items</p>
                        <ul class="mt-2 list-disc space-y-1 pl-5 text-ink-700">
                            @foreach($pr->items as $it)<li>{{ $it->medicine_name }} {{ $it->dose }} {{ $it->frequency }} {{ $it->duration }} {{ $it->instruction }}</li>@endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('pharmacy.sales.store') }}" class="space-y-5">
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
                            <label class="ui-label" for="doctor_id">Doctor</label>
                            <select name="doctor_id" id="doctor_id" class="ui-input mt-1">
                                <option value="">—</option>
                                @foreach($doctors as $d)<option value="{{$d->id}}" @selected(old('doctor_id', optional($prescriptions->firstWhere('id',$selectedPrescription))->doctor_id)==$d->id)>{{$d->name}}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label class="ui-label" for="sale_date">Sale Date <span class="text-danger">*</span></label>
                            <input type="date" name="sale_date" id="sale_date" value="{{ old('sale_date', now()->toDateString()) }}" class="ui-input mt-1" required>
                        </div>
                        <div>
                            <label class="ui-label" for="case_reference_id">Case (open/reuse) <span class="font-normal text-ink-500">— optional</span></label>
                            <select name="case_reference_id" id="case_reference_id" class="ui-input mt-1">
                                <option value="">None</option>
                                @foreach($openCases as $c)<option value="{{$c->id}}" @selected(old('case_reference_id', optional($prescriptions->firstWhere('id',$selectedPrescription))->case_reference_id)==$c->id)>{{$c->case_no}} ({{$c->type}} {{$c->opened_at?->format('Y-m-d')}})</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label class="ui-label" for="prescription_id">Prescription</label>
                            <select name="prescription_id" id="prescription_id" class="ui-input mt-1">
                                <option value="">None</option>
                                @foreach($prescriptions as $pr)<option value="{{$pr->id}}" @selected(old('prescription_id',$selectedPrescription)==$pr->id)>{{$pr->prescription_no}}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label class="ui-label" for="discount_percent">Discount %</label>
                            <input type="number" step="0.01" min="0" max="100" name="discount_percent" id="discount_percent" value="{{ old('discount_percent',0) }}" class="ui-input mt-1">
                        </div>
                    </div>

                    <div>
                        <div class="mb-2 flex items-center justify-between gap-3">
                            <div>
                                <p class="ui-kicker">Line items</p>
                                <h4 class="text-sm font-semibold text-ink-900">Medicines to dispense</h4>
                            </div>
                        </div>
                        <div class="ui-table-wrap rounded-xl border border-ink-200">
                            <table class="ui-table">
                                <thead>
                                    <tr>
                                        <th class="ui-th">Batch / Medicine</th>
                                        <th class="ui-th text-right">Qty</th>
                                        <th class="ui-th text-right">Unit Price</th>
                                    </tr>
                                </thead>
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
                                    <tr>
                                        <td class="ui-td min-w-[320px]">
                                            <select name="items[{{$i}}][medicine_batch_id]" class="ui-input w-full batch-select" data-index="{{$i}}">
                                                <option value="">—</option>
                                                @foreach($batches as $b)
                                                    @php $avail = (float)$b->stock_qty - (float)$b->sold_qty; @endphp
                                                    <option value="{{$b->id}}" data-price="{{$b->sale_price}}" @selected(old("items.$i.medicine_batch_id", $p['batch_id'] ?? null)==$b->id)>
                                                        {{ $b->medicine?->name }} | {{ $b->batch_no }} | Avail: {{ number_format($avail,2) }} | {{ number_format((float)$b->sale_price,2) }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="ui-td"><input name="items[{{$i}}][quantity]" type="number" step="0.01" min="0" value="{{ old("items.$i.quantity", $p['qty'] ?? '') }}" class="ui-input w-28 text-right tabular-nums"></td>
                                        <td class="ui-td"><input name="items[{{$i}}][unit_price]" id="price-{{$i}}" type="number" step="0.01" min="0" value="{{ old("items.$i.unit_price", $p['price'] ?? '') }}" class="ui-input w-32 text-right tabular-nums"></td>
                                    </tr>
                                @endfor
                                </tbody>
                            </table>
                        </div>
                        <p class="mt-2 text-xs text-ink-500">Stock is reduced on save. Only active batches with available stock are listed. Prescription items are prefilled by medicine-name match when possible.</p>
                    </div>

                    <div>
                        <label class="ui-label" for="notes">Notes</label>
                        <textarea name="notes" id="notes" rows="2" class="ui-input mt-1">{{ old('notes') }}</textarea>
                    </div>
                    <div class="flex items-center gap-3 border-t border-ink-200 pt-4">
                        <button class="ui-btn-primary">Create Sale</button>
                        <a href="{{ route('pharmacy.sales.index') }}" class="ui-btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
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
