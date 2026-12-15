<x-app-layout>
    <x-slot name="header"><div class="flex justify-between items-center"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Purchase {{ $purchase->purchase_no }}</h2><a href="{{ route('pharmacy.purchases.index') }}" class="text-indigo-600">Back</a></div></x-slot>
    <div class="py-6"><div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-4">
        <div class="bg-white p-6 shadow-sm rounded grid grid-cols-2 gap-3 text-sm">
            <div><strong>Supplier:</strong> {{ $purchase->supplier?->name }}</div><div><strong>Date:</strong> {{ optional($purchase->purchase_date)->format('Y-m-d') }}</div>
            <div><strong>Reference:</strong> {{ $purchase->reference_no ?? '-' }}</div><div><strong>Total:</strong> {{ number_format((float)$purchase->total_amount,2) }}</div>
            <div class="col-span-2"><strong>Notes:</strong> {{ $purchase->notes }}</div>
        </div>
        <div class="bg-white p-6 shadow-sm rounded overflow-x-auto">
            <table class="min-w-full text-sm"><thead><tr class="border-b"><th class="p-2 text-left">Medicine</th><th class="p-2">Batch</th><th class="p-2">Expiry</th><th class="p-2">Qty</th><th class="p-2">Purchase</th><th class="p-2">Sale</th><th class="p-2">Amount</th></tr></thead>
            <tbody>@foreach($purchase->items as $i)<tr class="border-b"><td class="p-2">{{ $i->medicine?->name }}</td><td class="p-2">{{ $i->batch_no }}</td><td class="p-2">{{ optional($i->expiry_date)->format('Y-m-d') ?? '-' }}</td><td class="p-2">{{ number_format((float)$i->quantity,2) }}</td><td class="p-2">{{ number_format((float)$i->purchase_price,2) }}</td><td class="p-2">{{ number_format((float)$i->sale_price,2) }}</td><td class="p-2">{{ number_format((float)$i->amount,2) }}</td></tr>@endforeach</tbody></table>
        </div>
    </div></div>
</x-app-layout>
