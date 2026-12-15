<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Blood Issue {{ $issue->issue_no }}</h2></x-slot>
    <div class="py-6">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if(session('status')) <div class="bg-green-50 text-green-800 p-3 rounded">{{ session('status') }}</div> @endif
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="grid grid-cols-2 gap-2 text-sm mb-4">
                    <div><span class="text-gray-500">Patient:</span> {{ $issue->patient?->name }} ({{ $issue->patient?->uhid }})</div>
                    <div><span class="text-gray-500">Date:</span> {{ $issue->issue_date?->format('Y-m-d') }}</div>
                    <div><span class="text-gray-500">Case:</span> {{ $issue->caseReference?->case_no ?? '-' }}</div>
                    <div><span class="text-gray-500">Doctor:</span> {{ $issue->doctor?->name ?? '-' }}</div>
                    <div><span class="text-gray-500">Net:</span> {{ number_format((float)$issue->net_amount,2) }}</div>
                    <div><span class="text-gray-500">Invoice:</span> @if($issue->invoice)<a class="text-indigo-600 underline" href="{{ route('billing.invoices.show', $issue->invoice) }}">{{ $issue->invoice->invoice_no }}</a>@endif</div>
                </div>
                <table class="min-w-full text-sm">
                    <thead><tr class="border-b"><th class="text-left py-2">Bag</th><th class="text-left">Group</th><th class="text-left">Component</th><th class="text-right">Amount</th></tr></thead>
                    <tbody>
                    @foreach($issue->items as $item)
                        <tr class="border-b">
                            <td class="py-2">{{ $item->bag?->bag_no }}</td>
                            <td>{{ $item->bag?->bloodGroup?->name }}</td>
                            <td>{{ $item->bag?->component?->name }}</td>
                            <td class="text-right">{{ number_format((float)$item->amount,2) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                <div class="mt-4"><a href="{{ route('blood-bank.index') }}" class="underline text-sm text-gray-600">Back</a></div>
            </div>
        </div>
    </div>
</x-app-layout>
