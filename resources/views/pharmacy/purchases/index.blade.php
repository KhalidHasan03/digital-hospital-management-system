<x-app-layout>
    <x-slot name="header"><div class="flex justify-between items-center"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Medicine Purchases</h2>@can('pharmacy.add')<a href="{{ route('pharmacy.purchases.create') }}" class="px-4 py-2 bg-indigo-600 text-white rounded">New Purchase</a>@endcan</div></x-slot>
    <div class="py-6"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8"><div class="bg-white shadow-sm rounded overflow-x-auto">
        @if(session('status'))<div class="p-3 bg-green-100 text-green-800">{{ session('status') }}</div>@endif
        <table class="min-w-full text-sm"><thead><tr class="border-b text-left"><th class="p-3">Purchase No</th><th class="p-3">Date</th><th class="p-3">Supplier</th><th class="p-3">Total</th><th class="p-3"></th></tr></thead>
        <tbody>@foreach($purchases as $p)<tr class="border-b"><td class="p-3">{{ $p->purchase_no }}</td><td class="p-3">{{ optional($p->purchase_date)->format('Y-m-d') }}</td><td class="p-3">{{ $p->supplier?->name }}</td><td class="p-3">{{ number_format((float)$p->total_amount,2) }}</td><td class="p-3"><a class="text-indigo-600" href="{{ route('pharmacy.purchases.show',$p) }}">View</a></td></tr>@endforeach</tbody></table>
    </div><div class="mt-3">{{ $purchases->links() }}</div></div></div>
</x-app-layout>
