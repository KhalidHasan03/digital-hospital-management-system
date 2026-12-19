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
        <form method="GET" class="ui-card grid grid-cols-1 gap-3 p-4 sm:grid-cols-[minmax(0,1fr)_12rem_auto_auto] sm:items-center">
            <div class="relative min-w-0"><x-icons.search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" /><input name="q" value="{{ $search }}" placeholder="Search invoice or patient" class="ui-input h-10 pl-9 text-sm" /></div>
            <div class="relative"><select name="status" class="ui-input ui-select-custom h-10 appearance-none pr-9 text-sm">
                <option value="">All statuses</option>
                @foreach(['issued','partially_paid','paid','void'] as $s)
                    <option value="{{$s}}" @selected($status===$s)>{{$s}}</option>
                @endforeach
            </select><x-icons.chevron-down class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" /></div>
            <button class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-brand-700 px-4 text-sm font-semibold text-white hover:bg-brand-800"><x-icons.search class="h-4 w-4" />Filter</button>
            @if($search !== '' || $status !== '')<a href="{{ route('billing.invoices.index') }}" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg border border-ink-200 px-4 text-sm font-semibold text-ink-600 hover:bg-canvas"><x-icons.close class="h-4 w-4" />Reset</a>@endif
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
                @if($invoices->isEmpty())<tr><td colspan="9" class="p-5"><x-ui.empty-state title="No invoices found" description="Try changing the search term or invoice status." /></td></tr>@endif
                </tbody>
            </table>
        </div>
        {{ $invoices->links() }}
    </div></div>
</x-app-layout>
