<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Invoices</h2>
            @can('billing.add')
            <a href="{{ route('billing.invoices.create') }}" class="px-4 py-2 bg-indigo-600 text-white rounded">New Invoice</a>
            @endcan
        </div>
    </x-slot>
    <div class="py-6"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if(session('status'))<div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>@endif
        <div class="bg-white p-4 shadow-sm rounded flex gap-6 text-sm">
            <div><strong>Outstanding invoices:</strong> {{ $outstandingCount }}</div>
            <div><strong>Total due:</strong> {{ number_format((float)$outstandingSum, 2) }}</div>
        </div>
        <form method="GET" class="flex gap-2">
            <input name="q" value="{{ $search }}" placeholder="Search invoice/patient" class="border rounded px-3 py-2 w-full" />
            <select name="status" class="border rounded px-3 py-2">
                <option value="">All statuses</option>
                @foreach(['issued','partially_paid','paid','void'] as $s)
                    <option value="{{$s}}" @selected($status===$s)>{{$s}}</option>
                @endforeach
            </select>
            <button class="px-4 py-2 bg-gray-800 text-white rounded">Filter</button>
        </form>
        <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead><tr class="border-b text-left"><th class="p-3">Invoice</th><th class="p-3">Bill</th><th class="p-3">Patient</th><th class="p-3">Date</th><th class="p-3">Net</th><th class="p-3">Paid</th><th class="p-3">Due</th><th class="p-3">Status</th><th class="p-3"></th></tr></thead>
                <tbody>
                @foreach($invoices as $inv)
                    <tr class="border-b">
                        <td class="p-3">{{ $inv->invoice_no }}</td>
                        <td class="p-3">{{ $inv->bill?->bill_no }}</td>
                        <td class="p-3">{{ $inv->patient?->name }} ({{ $inv->patient?->patient_no }})</td>
                        <td class="p-3">{{ optional($inv->invoice_date)->format('Y-m-d') }}</td>
                        <td class="p-3">{{ number_format((float)$inv->net_amount,2) }}</td>
                        <td class="p-3">{{ number_format((float)$inv->paid_amount - (float)$inv->refund_amount,2) }}</td>
                        <td class="p-3">{{ number_format((float)$inv->due_amount,2) }}</td>
                        <td class="p-3">{{ $inv->status }}</td>
                        <td class="p-3"><a class="text-indigo-600" href="{{ route('billing.invoices.show',$inv) }}">View</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $invoices->links() }}
    </div></div>
</x-app-layout>
