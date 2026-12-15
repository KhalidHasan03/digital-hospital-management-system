<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Outstanding Dues by Patient</h2></x-slot>
    <div class="py-6"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8"><div class="bg-white shadow-sm sm:rounded-lg p-6">
        <form method="GET" class="flex flex-wrap gap-3 items-end mb-4 text-sm">
            <label>From <input type="date" name="from" value="{{ $from }}" class="rounded border-gray-300"></label>
            <label>To <input type="date" name="to" value="{{ $to }}" class="rounded border-gray-300"></label>
            <x-primary-button>Filter</x-primary-button>
            <a class="underline text-indigo-600" href="{{ request()->fullUrlWithQuery(['export'=>'csv']) }}">CSV/Excel</a>
            <a class="underline text-indigo-600" href="{{ request()->fullUrlWithQuery(['export'=>'pdf']) }}">PDF</a>
            <a class="underline text-gray-600" href="{{ route('reports.index') }}">Back</a>
        </form>
        <table class="min-w-full text-sm">
            <thead><tr class="border-b"><th class="text-left py-2">Invoice</th><th class="text-left">Date</th><th class="text-left">Patient</th><th class="text-right">Net</th><th class="text-right">Paid</th><th class="text-right">Due</th><th class="text-left">Status</th></tr></thead>
            <tbody>@foreach($rows as $r)<tr class="border-b"><td class="py-2">{{ $r->invoice_no }}</td><td>{{ optional($r->invoice_date)->format('Y-m-d') }}</td><td>{{ $r->patient?->name }} ({{ $r->patient?->uhid }})</td><td class="text-right">{{ number_format((float)$r->net_amount,2) }}</td><td class="text-right">{{ number_format((float)$r->paid_amount,2) }}</td><td class="text-right">{{ number_format((float)$r->due_amount,2) }}</td><td>{{ $r->status }}</td></tr>@endforeach</tbody>
        </table>
    </div></div></div>
</x-app-layout>
