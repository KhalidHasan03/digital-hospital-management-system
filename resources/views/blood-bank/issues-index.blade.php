<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Blood Bank</h2></x-slot>
    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if(session('status')) <div class="bg-green-50 text-green-800 p-3 rounded">{{ session('status') }}</div> @endif
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="flex justify-between items-center mb-4">
                    <div>
                        <h3 class="font-semibold">Stock by Blood Group</h3>
                        <div class="text-sm text-gray-600 mt-1">
                            @foreach($stock as $g)
                                <span class="inline-block mr-3">{{ $g->name }}: <strong>{{ $g->available_bags_count }}</strong></span>
                            @endforeach
                        </div>
                    </div>
                    <div class="space-x-3">
                        @can('blood-bank.add')<a href="{{ route('blood-bank.donors.index') }}" class="text-indigo-600 underline">Donors/Bags</a>@endcan
                        @can('blood-bank.add')<a href="{{ route('blood-bank.issues.create') }}" class="text-indigo-600 underline">Issue Blood</a>@endcan
                    </div>
                </div>
                <h3 class="font-semibold mb-2">Blood Issues</h3>
                <table class="min-w-full text-sm">
                    <thead><tr class="border-b"><th class="text-left py-2">Issue</th><th class="text-left">Date</th><th class="text-left">Patient</th><th class="text-left">Net</th><th class="text-left">Invoice</th></tr></thead>
                    <tbody>
                    @foreach($issues as $i)
                        <tr class="border-b">
                            <td class="py-2"><a class="text-indigo-600 underline" href="{{ route('blood-bank.issues.show', $i) }}">{{ $i->issue_no }}</a></td>
                            <td>{{ $i->issue_date?->format('Y-m-d') }}</td>
                            <td>{{ $i->patient?->name }} ({{ $i->patient?->uhid }})</td>
                            <td>{{ number_format((float)$i->net_amount,2) }}</td>
                            <td>@if($i->invoice)<a class="text-indigo-600 underline" href="{{ route('billing.invoices.show', $i->invoice) }}">{{ $i->invoice->invoice_no }}</a>@endif</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                <div class="mt-3">{{ $issues->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
