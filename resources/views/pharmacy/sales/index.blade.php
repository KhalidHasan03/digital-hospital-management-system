<x-app-layout>
    <x-slot name="header"><div class="flex justify-between items-center"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Pharmacy Sales</h2>@can('pharmacy.add')<a href="{{ route('pharmacy.sales.create') }}" class="px-4 py-2 bg-indigo-600 text-white rounded">New Sale</a>@endcan</div></x-slot>
    <div class="py-6"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if(session('status'))<div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>@endif
        <form method="GET" class="ui-card flex flex-col gap-3 p-4 sm:flex-row sm:items-center"><div class="relative min-w-0 flex-1"><x-icons.search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" /><input name="q" value="{{ $search }}" placeholder="Sale number or patient" class="ui-input h-10 pl-9 text-sm"></div><button class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-brand-700 px-4 text-sm font-semibold text-white hover:bg-brand-800"><x-icons.search class="h-4 w-4" />Search sales</button>@if($search !== '')<a href="{{ route('pharmacy.sales.index') }}" class="inline-flex h-10 items-center justify-center rounded-lg border border-ink-200 px-4 text-sm font-semibold text-ink-600 hover:bg-canvas">Reset</a>@endif</form>
        <div class="bg-white shadow-sm rounded overflow-x-auto">
            <table class="min-w-full text-sm"><thead><tr class="border-b text-left"><th class="p-3">Sale No</th><th class="p-3">Date</th><th class="p-3">Patient</th><th class="p-3">Doctor</th><th class="p-3">Net</th><th class="p-3">Invoice</th><th class="p-3"></th></tr></thead>
            <tbody>@foreach($sales as $s)
                <tr class="border-b"><td class="p-3">{{ $s->sale_no }}</td><td class="p-3">{{ optional($s->sale_date)->format('Y-m-d') }}</td><td class="p-3">{{ $s->patient?->name ?? '-' }}</td><td class="p-3">{{ $s->doctor?->name ?? '-' }}</td><td class="p-3">{{ number_format((float)$s->net_amount,2) }}</td><td class="p-3">{{ $s->invoice?->invoice_no ?? '-' }}</td><td class="p-3"><a class="text-indigo-600" href="{{ route('pharmacy.sales.show',$s) }}">View</a></td></tr>
            @endforeach
            @if($sales->isEmpty())<tr><td colspan="7" class="p-5"><x-ui.empty-state title="No sales found" description="Try another sale number or patient." /></td></tr>@endif
            </tbody></table>
        </div>
        {{ $sales->links() }}
    </div></div>
</x-app-layout>
