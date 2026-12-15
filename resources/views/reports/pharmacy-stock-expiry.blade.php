<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Pharmacy Stock & Expiry</h2></x-slot>
    <div class="py-6"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8"><div class="bg-white shadow-sm sm:rounded-lg p-6">
        <form method="GET" class="flex flex-wrap gap-3 items-end mb-4 text-sm">
            <label>Expiry From <input type="date" name="from" value="{{ $from }}" class="rounded border-gray-300"></label>
            <label>Expiry To <input type="date" name="to" value="{{ $to }}" class="rounded border-gray-300"></label>
            <x-primary-button>Filter</x-primary-button>
            <a class="underline text-indigo-600" href="{{ request()->fullUrlWithQuery(['export'=>'csv']) }}">CSV/Excel</a>
            <a class="underline text-indigo-600" href="{{ request()->fullUrlWithQuery(['export'=>'pdf']) }}">PDF</a>
            <a class="underline text-gray-600" href="{{ route('reports.index') }}">Back</a>
        </form>
        <table class="min-w-full text-sm">
            <thead><tr class="border-b"><th class="text-left py-2">Medicine</th><th class="text-left">Batch</th><th class="text-left">Expiry</th><th class="text-right">Available</th><th class="text-left">In Window</th><th class="text-right">Sale Price</th></tr></thead>
            <tbody>@foreach($rows as $r)<tr class="border-b"><td class="py-2">{{ $r['medicine'] }}</td><td>{{ $r['batch_no'] }}</td><td>{{ $r['expiry_date'] }}</td><td class="text-right">{{ $r['available'] }}</td><td>{{ $r['in_expiry_window'] }}</td><td class="text-right">{{ number_format((float)$r['sale_price'],2) }}</td></tr>@endforeach</tbody>
        </table>
    </div></div></div>
</x-app-layout>
