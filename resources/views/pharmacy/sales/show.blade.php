<x-app-layout>
    <x-slot name="header"><div class="flex justify-between items-center"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Pharmacy Sale {{ $sale->sale_no }}</h2><div class="flex gap-3">@can('pharmacy.edit')<a href="{{ route('pharmacy.sales.return.create',$sale) }}" class="px-3 py-2 bg-red-600 text-white rounded">Return</a>@endcan<a href="{{ route('pharmacy.sales.index') }}" class="text-indigo-600 self-center">Back</a></div></div></x-slot>
    <div class="py-6"><div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if(session('status'))<div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>@endif
        <div class="bg-white p-6 shadow-sm rounded grid grid-cols-2 gap-3 text-sm">
            <div><strong>Sale No:</strong> {{ $sale->sale_no }}</div><div><strong>Date:</strong> {{ optional($sale->sale_date)->format('Y-m-d') }}</div>
            <div><strong>Patient:</strong> {{ $sale->patient?->name }} ({{ $sale->patient?->patient_no }})</div><div><strong>Doctor:</strong> {{ $sale->doctor?->name ?? '-' }}</div>
            <div><strong>Case:</strong> {{ $sale->caseReference?->case_no ?? '-' }}</div><div><strong>Prescription:</strong> {{ $sale->prescription?->prescription_no ?? '-' }}</div>
            <div><strong>Invoice:</strong> @if($sale->invoice)<a class="text-indigo-600" href="{{ route('billing.invoices.show',$sale->invoice) }}">{{ $sale->invoice->invoice_no }}</a>@else - @endif</div><div><strong>Status:</strong> {{ $sale->status }}</div>
            <div><strong>Subtotal:</strong> {{ number_format((float)$sale->subtotal,2) }}</div><div><strong>Discount:</strong> {{ number_format((float)$sale->discount_amount,2) }} ({{ number_format((float)$sale->discount_percent,2) }}%)</div>
            <div><strong>Tax:</strong> {{ number_format((float)$sale->tax_amount,2) }}</div><div><strong>Net:</strong> {{ number_format((float)$sale->net_amount,2) }}</div>
            <div class="col-span-2"><strong>Notes:</strong> {{ $sale->notes }}</div>
        </div>
        <div class="bg-white p-6 shadow-sm rounded overflow-x-auto">
            <h3 class="font-semibold mb-3">Items</h3>
            <table class="min-w-full text-sm"><thead><tr class="border-b"><th class="p-2 text-left">Medicine</th><th class="p-2">Batch</th><th class="p-2">Qty</th><th class="p-2">Unit Price</th><th class="p-2">Tax%</th><th class="p-2">Amount</th></tr></thead>
            <tbody>@foreach($sale->items as $item)
                <tr class="border-b"><td class="p-2">{{ $item->medicine?->name }}</td><td class="p-2">{{ $item->batch?->batch_no }}</td><td class="p-2">{{ number_format((float)$item->quantity,2) }}</td><td class="p-2">{{ number_format((float)$item->unit_price,2) }}</td><td class="p-2">{{ number_format((float)$item->tax_percent,2) }}</td><td class="p-2">{{ number_format((float)$item->amount,2) }}</td></tr>
            @endforeach</tbody></table>
        </div>
        <div class="bg-white p-6 shadow-sm rounded overflow-x-auto">
            <h3 class="font-semibold mb-3">Returns</h3>
            <table class="min-w-full text-sm"><thead><tr class="border-b"><th class="p-2 text-left">Return No</th><th class="p-2">Date</th><th class="p-2">Net</th><th class="p-2">Refund</th><th class="p-2">Reason</th></tr></thead>
            <tbody>@forelse($sale->returns as $ret)
                <tr class="border-b"><td class="p-2">{{ $ret->return_no }}</td><td class="p-2">{{ optional($ret->return_date)->format('Y-m-d') }}</td><td class="p-2">{{ number_format((float)$ret->net_amount,2) }}</td><td class="p-2">{{ $ret->payment?->payment_no ?? '-' }}</td><td class="p-2">{{ $ret->reason }}</td></tr>
            @empty<tr><td class="p-2 text-gray-500" colspan="5">No returns.</td></tr>@endforelse</tbody></table>
        </div>
    </div></div>
</x-app-layout>
