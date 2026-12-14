<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">New Invoice</h2></x-slot>
    <div class="py-6"><div class="max-w-5xl mx-auto sm:px-6 lg:px-8"><div class="bg-white p-6 shadow-sm rounded">
        @if($errors->any())<div class="mb-4 p-3 bg-red-100 text-red-800 rounded"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
        <form method="POST" action="{{ route('billing.invoices.store') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-3 gap-4">
                <label>Patient*
                    <select name="patient_id" class="border rounded w-full p-2" required>
                        <option value="">Select</option>
                        @foreach($patients as $p)<option value="{{$p->id}}" @selected(old('patient_id')==$p->id)>{{$p->patient_no}} - {{$p->name}}</option>@endforeach
                    </select>
                </label>
                <label>Visit Type
                    <select name="visit_type" class="border rounded w-full p-2">@foreach(['opd','ipd','emergency','pathology','radiology','pharmacy'] as $t)<option value="{{$t}}" @selected(old('visit_type','opd')===$t)>{{strtoupper($t)}}</option>@endforeach</select>
                </label>
                <label>Invoice Date*<input type="date" name="invoice_date" value="{{ old('invoice_date', now()->toDateString()) }}" class="border rounded w-full p-2" required></label>
                <label>Discount %<input type="number" step="0.01" min="0" max="100" name="discount_percent" value="{{ old('discount_percent',0) }}" class="border rounded w-full p-2"></label>
                <label>Tax %<input type="number" step="0.01" min="0" max="100" name="tax_percent" value="{{ old('tax_percent',0) }}" class="border rounded w-full p-2"></label>
            </div>
            <div>
                <h3 class="font-semibold mb-2">Items</h3>
                <table class="min-w-full text-sm" id="items-table">
                    <thead><tr class="border-b"><th class="p-2 text-left">Charge</th><th class="p-2 text-left">Description</th><th class="p-2">Qty</th><th class="p-2">Unit Price</th></tr></thead>
                    <tbody>
                    @for($i=0;$i<3;$i++)
                        <tr class="border-b">
                            <td class="p-2"><select name="items[{{$i}}][charge_id]" class="border rounded p-2 charge-select" data-index="{{$i}}"><option value="">-</option>@foreach($charges as $c)<option value="{{$c->id}}" data-name="{{$c->name}}" data-price="{{$c->standard_charge}}">{{$c->name}} ({{$c->standard_charge}})</option>@endforeach</select></td>
                            <td class="p-2"><input name="items[{{$i}}][description]" id="desc-{{$i}}" class="border rounded p-2 w-full" value="{{ old("items.$i.description") }}"></td>
                            <td class="p-2"><input name="items[{{$i}}][quantity]" type="number" step="0.01" min="0.01" value="{{ old("items.$i.quantity",1) }}" class="border rounded p-2 w-24"></td>
                            <td class="p-2"><input name="items[{{$i}}][unit_price]" id="price-{{$i}}" type="number" step="0.01" min="0" value="{{ old("items.$i.unit_price",0) }}" class="border rounded p-2 w-32"></td>
                        </tr>
                    @endfor
                    </tbody>
                </table>
                <p class="text-xs text-gray-600 mt-2">Leave unused rows blank (description required only for used rows).</p>
            </div>
            <label class="block">Notes<textarea name="notes" class="border rounded w-full p-2">{{ old('notes') }}</textarea></label>
            <button class="px-4 py-2 bg-indigo-600 text-white rounded">Create Invoice</button>
        </form>
    </div></div></div>
    <script>
        document.querySelectorAll('.charge-select').forEach(sel => {
            sel.addEventListener('change', e => {
                const opt = e.target.selectedOptions[0];
                const idx = e.target.dataset.index;
                if (opt && opt.dataset.name) {
                    const desc = document.getElementById('desc-' + idx);
                    const price = document.getElementById('price-' + idx);
                    if (desc && !desc.value) desc.value = opt.dataset.name;
                    if (price && (price.value === '0' || price.value === '0.00' || !price.value)) price.value = opt.dataset.price;
                }
            });
        });
    </script>
</x-app-layout>
