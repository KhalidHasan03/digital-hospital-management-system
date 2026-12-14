<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Invoice {{ $invoice->invoice_no }}</h2>
            <div class="space-x-2">
                <a href="{{ route('billing.invoices.print',$invoice) }}" class="px-3 py-2 bg-gray-800 text-white rounded">Print / PDF</a>
            </div>
        </div>
    </x-slot>
    <div class="py-6"><div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if(session('status'))<div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="p-3 bg-red-100 text-red-800 rounded"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
        <div class="bg-white p-6 shadow-sm rounded grid grid-cols-3 gap-3 text-sm">
            <div><strong>Invoice:</strong> {{ $invoice->invoice_no }}</div>
            <div><strong>Bill:</strong> {{ $invoice->bill?->bill_no }}</div>
            <div><strong>Status:</strong> {{ $invoice->status }}</div>
            <div><strong>Patient:</strong> {{ $invoice->patient?->name }} ({{ $invoice->patient?->patient_no }})</div>
            <div><strong>Date:</strong> {{ optional($invoice->invoice_date)->format('Y-m-d') }}</div>
            <div><strong>Visit:</strong> {{ strtoupper($invoice->bill?->visit_type ?? '') }}</div>
        </div>
        <div class="bg-white p-6 shadow-sm rounded overflow-x-auto">
            <table class="min-w-full text-sm"><thead><tr class="border-b text-left"><th class="p-2">Description</th><th class="p-2">Qty</th><th class="p-2">Unit</th><th class="p-2">Amount</th></tr></thead>
            <tbody>@foreach($invoice->items as $item)<tr class="border-b"><td class="p-2">{{ $item->description }}</td><td class="p-2">{{ $item->quantity }}</td><td class="p-2">{{ number_format((float)$item->unit_price,2) }}</td><td class="p-2">{{ number_format((float)$item->amount,2) }}</td></tr>@endforeach</tbody></table>
            <div class="mt-4 ml-auto max-w-sm text-sm space-y-1">
                <div class="flex justify-between"><span>Subtotal</span><span>{{ number_format((float)$invoice->subtotal,2) }}</span></div>
                <div class="flex justify-between"><span>Discount ({{ $invoice->discount_percent }}%)</span><span>-{{ number_format((float)$invoice->discount_amount,2) }}</span></div>
                <div class="flex justify-between"><span>Tax ({{ $invoice->tax_percent }}%)</span><span>{{ number_format((float)$invoice->tax_amount,2) }}</span></div>
                <div class="flex justify-between font-semibold"><span>Net</span><span>{{ number_format((float)$invoice->net_amount,2) }}</span></div>
                <div class="flex justify-between"><span>Paid</span><span>{{ number_format((float)$invoice->paid_amount,2) }}</span></div>
                <div class="flex justify-between"><span>Refunded</span><span>{{ number_format((float)$invoice->refund_amount,2) }}</span></div>
                <div class="flex justify-between font-semibold"><span>Due</span><span>{{ number_format((float)$invoice->due_amount,2) }}</span></div>
            </div>
        </div>
        <div class="grid grid-cols-2 gap-4">
            <div class="bg-white p-6 shadow-sm rounded">
                <h3 class="font-semibold mb-3">Record Payment / Refund</h3>
                @can('billing.add')
                <form method="POST" action="{{ route('billing.invoices.payments.store',$invoice) }}" class="space-y-3">
                    @csrf
                    <select name="type" class="border rounded w-full p-2"><option value="payment">Payment</option><option value="refund">Refund</option></select>
                    <input name="amount" type="number" step="0.01" min="0.01" class="border rounded w-full p-2" placeholder="Amount" required>
                    <select name="method" class="border rounded w-full p-2">@foreach(['cash','card','bank','mobile_banking','other'] as $m)<option value="{{$m}}">{{$m}}</option>@endforeach</select>
                    <input name="paid_at" type="datetime-local" value="{{ now()->format('Y-m-d\TH:i') }}" class="border rounded w-full p-2">
                    <input name="reference_no" class="border rounded w-full p-2" placeholder="Reference no">
                    <textarea name="notes" class="border rounded w-full p-2" placeholder="Notes"></textarea>
                    <button class="px-4 py-2 bg-indigo-600 text-white rounded">Save</button>
                </form>
                @else
                <p class="text-sm text-gray-600">No permission.</p>
                @endcan
            </div>
            <div class="bg-white p-6 shadow-sm rounded overflow-x-auto">
                <h3 class="font-semibold mb-3">Payments</h3>
                <table class="min-w-full text-sm"><thead><tr class="border-b text-left"><th class="p-2">No</th><th class="p-2">Type</th><th class="p-2">Amount</th><th class="p-2">Method</th><th class="p-2">At</th></tr></thead>
                <tbody>@foreach($invoice->payments as $p)<tr class="border-b"><td class="p-2">{{ $p->payment_no }}</td><td class="p-2">{{ $p->type }}</td><td class="p-2">{{ number_format((float)$p->amount,2) }}</td><td class="p-2">{{ $p->method }}</td><td class="p-2">{{ optional($p->paid_at)->format('Y-m-d H:i') }}</td></tr>@endforeach</tbody></table>
            </div>
        </div>
    </div></div>
</x-app-layout>
