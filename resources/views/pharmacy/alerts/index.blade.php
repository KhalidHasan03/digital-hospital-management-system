<x-app-layout>
    <x-slot name="header"><div class="flex justify-between items-center"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Pharmacy Stock Alerts</h2><a href="{{ route('pharmacy.medicines.index') }}" class="text-indigo-600">Medicines</a></div></x-slot>
    <div class="py-6"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
        <div class="bg-white shadow-sm rounded p-4 overflow-x-auto">
            <h3 class="font-semibold mb-3 text-red-700">Low Stock / Reorder</h3>
            <table class="min-w-full text-sm"><thead><tr class="border-b text-left"><th class="p-2">Medicine</th><th class="p-2">Available</th><th class="p-2">Min</th><th class="p-2">Reorder</th></tr></thead>
            <tbody>@forelse($lowStock as $m)
                @php $avail = (float)($m->stock_on_hand ?? 0) - (float)($m->sold_on_hand ?? 0); @endphp
                <tr class="border-b"><td class="p-2"><a class="text-indigo-600" href="{{ route('pharmacy.medicines.show',$m) }}">{{ $m->name }}</a></td><td class="p-2 text-red-700 font-semibold">{{ number_format($avail,2) }}</td><td class="p-2">{{ $m->min_stock_level }}</td><td class="p-2">{{ $m->reorder_level }}</td></tr>
            @empty<tr><td class="p-2 text-gray-500" colspan="4">No low-stock medicines.</td></tr>@endforelse</tbody></table>
        </div>
        <div class="bg-white shadow-sm rounded p-4 overflow-x-auto">
            <h3 class="font-semibold mb-3 text-amber-700">Near Expiry (next 30 days)</h3>
            <table class="min-w-full text-sm"><thead><tr class="border-b text-left"><th class="p-2">Medicine</th><th class="p-2">Batch</th><th class="p-2">Expiry</th><th class="p-2">Available</th></tr></thead>
            <tbody>@forelse($nearExpiry as $b)
                <tr class="border-b"><td class="p-2">{{ $b->medicine?->name }}</td><td class="p-2">{{ $b->batch_no }}</td><td class="p-2">{{ optional($b->expiry_date)->format('Y-m-d') }}</td><td class="p-2">{{ number_format((float)$b->stock_qty - (float)$b->sold_qty,2) }}</td></tr>
            @empty<tr><td class="p-2 text-gray-500" colspan="4">No near-expiry batches.</td></tr>@endforelse</tbody></table>
        </div>
        <div class="bg-white shadow-sm rounded p-4 overflow-x-auto">
            <h3 class="font-semibold mb-3 text-gray-700">Expired (still in stock)</h3>
            <table class="min-w-full text-sm"><thead><tr class="border-b text-left"><th class="p-2">Medicine</th><th class="p-2">Batch</th><th class="p-2">Expiry</th><th class="p-2">Available</th></tr></thead>
            <tbody>@forelse($expired as $b)
                <tr class="border-b"><td class="p-2">{{ $b->medicine?->name }}</td><td class="p-2">{{ $b->batch_no }}</td><td class="p-2">{{ optional($b->expiry_date)->format('Y-m-d') }}</td><td class="p-2">{{ number_format((float)$b->stock_qty - (float)$b->sold_qty,2) }}</td></tr>
            @empty<tr><td class="p-2 text-gray-500" colspan="4">No expired stock.</td></tr>@endforelse</tbody></table>
        </div>
    </div></div>
</x-app-layout>
