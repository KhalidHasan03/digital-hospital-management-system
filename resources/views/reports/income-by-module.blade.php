<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Income by Module</h2></x-slot>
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
            <thead><tr class="border-b"><th class="text-left py-2">Module</th><th class="text-right">Payments</th><th class="text-right">Total</th></tr></thead>
            <tbody>@foreach($rows as $r)<tr class="border-b"><td class="py-2">{{ ucfirst(str_replace('_',' ',$r->module)) }}</td><td class="text-right">{{ $r->payments_count }}</td><td class="text-right">৳{{ number_format((float)$r->total,2) }}</td></tr>@endforeach</tbody>
        </table>
    </div></div></div>
</x-app-layout>
