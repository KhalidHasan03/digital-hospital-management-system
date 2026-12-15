<x-app-layout>
    <x-slot name="header"><div class="flex justify-between items-center"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Medicine: {{ $medicine->name }}</h2><div class="flex gap-2"><a href="{{ route('pharmacy.medicines.edit',$medicine) }}" class="px-3 py-2 bg-gray-700 text-white rounded">Edit</a><a href="{{ route('pharmacy.medicines.index') }}" class="text-indigo-600 self-center">Back</a></div></div></x-slot>
    <div class="py-6"><div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if(session('status'))<div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="p-3 bg-red-100 text-red-800 rounded"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
        <div class="bg-white p-6 shadow-sm rounded grid grid-cols-2 gap-3 text-sm">
            <div><strong>Name:</strong> {{ $medicine->name }}</div><div><strong>Generic:</strong> {{ $medicine->generic_name ?? '-' }}</div>
            <div><strong>Category:</strong> {{ $medicine->category?->name ?? '-' }}</div><div><strong>Company:</strong> {{ $medicine->company?->name ?? '-' }}</div>
            <div><strong>Unit:</strong> {{ $medicine->unit ?? '-' }}</div><div><strong>Selling Price:</strong> {{ number_format((float)$medicine->selling_price,2) }}</div>
            <div><strong>Tax %:</strong> {{ number_format((float)$medicine->tax_percent,2) }}</div><div><strong>Min Stock:</strong> {{ $medicine->min_stock_level }}</div>
            <div><strong>Active:</strong> {{ $medicine->is_active ? 'Yes' : 'No' }}</div>
        </div>

        <div class="bg-white p-6 shadow-sm rounded">
            <h3 class="font-semibold mb-3">Add Batch / Stock</h3>
            @can('pharmacy.add')
            <form method="POST" action="{{ route('pharmacy.medicines.batches.store',$medicine) }}" class="grid grid-cols-3 gap-3">@csrf
                <label>Batch No*<input name="batch_no" class="border rounded w-full p-2" required></label>
                <label>Expiry Date<input type="date" name="expiry_date" class="border rounded w-full p-2"></label>
                <label>Purchase Price<input type="number" step="0.01" min="0" name="purchase_price" value="0" class="border rounded w-full p-2"></label>
                <label>Sale Price*<input type="number" step="0.01" min="0" name="sale_price" value="{{ $medicine->selling_price }}" class="border rounded w-full p-2" required></label>
                <label>Tax %<input type="number" step="0.01" min="0" name="tax_percent" value="{{ $medicine->tax_percent }}" class="border rounded w-full p-2"></label>
                <label>Stock Qty*<input type="number" step="0.01" min="0" name="stock_qty" value="0" class="border rounded w-full p-2" required></label>
                <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" checked> Active</label>
                <div class="col-span-3"><button class="px-4 py-2 bg-indigo-600 text-white rounded">Add Batch</button></div>
            </form>
            @endcan
        </div>

        <div class="bg-white p-6 shadow-sm rounded overflow-x-auto">
            <h3 class="font-semibold mb-3">Batches</h3>
            <table class="min-w-full text-sm"><thead><tr class="border-b text-left"><th class="p-2">Batch</th><th class="p-2">Expiry</th><th class="p-2">Purchase</th><th class="p-2">Sale</th><th class="p-2">Tax%</th><th class="p-2">Stock</th><th class="p-2">Sold</th><th class="p-2">Available</th><th class="p-2">Active</th></tr></thead>
            <tbody>@foreach($medicine->batches as $b)
                @php $avail = (float)$b->stock_qty - (float)$b->sold_qty; @endphp
                <tr class="border-b"><td class="p-2">{{ $b->batch_no }}</td><td class="p-2">{{ optional($b->expiry_date)->format('Y-m-d') ?? '-' }}</td><td class="p-2">{{ number_format((float)$b->purchase_price,2) }}</td><td class="p-2">{{ number_format((float)$b->sale_price,2) }}</td><td class="p-2">{{ number_format((float)$b->tax_percent,2) }}</td><td class="p-2">{{ number_format((float)$b->stock_qty,2) }}</td><td class="p-2">{{ number_format((float)$b->sold_qty,2) }}</td><td class="p-2 {{ $avail <= 0 ? 'text-red-600 font-semibold' : '' }}">{{ number_format($avail,2) }}</td><td class="p-2">{{ $b->is_active ? 'Yes' : 'No' }}</td></tr>
            @endforeach</tbody></table>
        </div>
    </div></div>
</x-app-layout>
