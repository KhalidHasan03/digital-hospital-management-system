<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">New Medicine Purchase</h2></x-slot>
    <div class="py-6"><div class="max-w-6xl mx-auto sm:px-6 lg:px-8"><div class="bg-white p-6 shadow-sm rounded">
        @if($errors->any())<div class="mb-4 p-3 bg-red-100 text-red-800 rounded"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
        <form method="POST" action="{{ route('pharmacy.purchases.store') }}" class="space-y-4">@csrf
            <div class="grid grid-cols-3 gap-4">
                <label>Supplier*<select name="supplier_id" class="border rounded w-full p-2" required><option value="">Select</option>@foreach($suppliers as $s)<option value="{{$s->id}}" @selected(old('supplier_id')==$s->id)>{{$s->name}}</option>@endforeach</select></label>
                <label>Purchase Date*<input type="date" name="purchase_date" value="{{ old('purchase_date', now()->toDateString()) }}" class="border rounded w-full p-2" required></label>
                <label>Reference<input name="reference_no" value="{{ old('reference_no') }}" class="border rounded w-full p-2"></label>
            </div>
            <table class="min-w-full text-sm"><thead><tr class="border-b"><th class="p-2 text-left">Medicine</th><th class="p-2">Batch</th><th class="p-2">Expiry</th><th class="p-2">Qty</th><th class="p-2">Purchase</th><th class="p-2">Sale</th><th class="p-2">Tax%</th></tr></thead>
            <tbody>@for($i=0;$i<5;$i++)<tr class="border-b">
                <td class="p-2"><select name="items[{{$i}}][medicine_id]" class="border rounded p-2 w-full"><option value="">-</option>@foreach($medicines as $m)<option value="{{$m->id}}" @selected(old("items.$i.medicine_id")==$m->id)>{{$m->name}}</option>@endforeach</select></td>
                <td class="p-2"><input name="items[{{$i}}][batch_no]" value="{{ old("items.$i.batch_no") }}" class="border rounded p-2 w-28"></td>
                <td class="p-2"><input type="date" name="items[{{$i}}][expiry_date]" value="{{ old("items.$i.expiry_date") }}" class="border rounded p-2"></td>
                <td class="p-2"><input type="number" step="0.01" min="0" name="items[{{$i}}][quantity]" value="{{ old("items.$i.quantity") }}" class="border rounded p-2 w-24"></td>
                <td class="p-2"><input type="number" step="0.01" min="0" name="items[{{$i}}][purchase_price]" value="{{ old("items.$i.purchase_price") }}" class="border rounded p-2 w-24"></td>
                <td class="p-2"><input type="number" step="0.01" min="0" name="items[{{$i}}][sale_price]" value="{{ old("items.$i.sale_price") }}" class="border rounded p-2 w-24"></td>
                <td class="p-2"><input type="number" step="0.01" min="0" name="items[{{$i}}][tax_percent]" value="{{ old("items.$i.tax_percent",0) }}" class="border rounded p-2 w-20"></td>
            </tr>@endfor</tbody></table>
            <label class="block">Notes<textarea name="notes" class="border rounded w-full p-2">{{ old('notes') }}</textarea></label>
            <button class="px-4 py-2 bg-indigo-600 text-white rounded">Save Purchase</button>
        </form>
    </div></div></div>
</x-app-layout>
