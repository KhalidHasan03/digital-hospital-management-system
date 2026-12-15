<x-app-layout>
    <x-slot name="header"><div class="flex justify-between items-center"><h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ ucfirst($labType) }} Bills</h2><div class="flex gap-2"><a href="{{ route($labType.'.tests.index') }}" class="px-3 py-2 bg-gray-700 text-white rounded">Tests</a>@can($labType.'.add')<a href="{{ route($labType.'.bills.create') }}" class="px-3 py-2 bg-indigo-600 text-white rounded">New Bill</a>@endcan</div></div></x-slot>
    <div class="py-6"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if(session('status'))<div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>@endif
        <form method="GET" class="flex gap-2"><input name="q" value="{{ $search }}" class="border rounded p-2" placeholder="Bill no / patient"><button class="px-4 py-2 bg-gray-800 text-white rounded">Search</button></form>
        <div class="bg-white shadow-sm rounded overflow-x-auto"><table class="min-w-full text-sm"><thead><tr class="border-b text-left"><th class="p-3">Bill No</th><th class="p-3">Date</th><th class="p-3">Patient</th><th class="p-3">Doctor</th><th class="p-3">Net</th><th class="p-3">Status</th><th class="p-3">Invoice</th><th class="p-3"></th></tr></thead>
        <tbody>@foreach($bills as $b)<tr class="border-b"><td class="p-3">{{ $b->bill_no }}</td><td class="p-3">{{ optional($b->bill_date)->format('Y-m-d') }}</td><td class="p-3">{{ $b->patient?->name }}</td><td class="p-3">{{ $b->doctor?->name ?? '-' }}</td><td class="p-3">{{ number_format((float)$b->net_amount,2) }}</td><td class="p-3">{{ $b->status }}</td><td class="p-3">{{ $b->invoice?->invoice_no ?? '-' }}</td><td class="p-3"><a class="text-indigo-600" href="{{ route($labType.'.bills.show',$b) }}">View</a></td></tr>@endforeach</tbody></table></div>
        {{ $bills->links() }}
    </div></div>
</x-app-layout>
