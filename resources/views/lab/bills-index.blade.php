<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="ui-kicker">Laboratory</p>
                <h2 class="mt-1 text-xl font-semibold text-ink-900">{{ ucfirst($labType) }} Bills</h2>
                <p class="mt-1 text-sm text-ink-500">Track lab billing, reports, and linked invoices.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route($labType.'.tests.index') }}" class="ui-btn-secondary">Tests</a>
                @can($labType.'.add')
                    <a href="{{ route($labType.'.bills.create') }}" class="ui-btn-primary">New Bill</a>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="space-y-4">
        @if(session('status'))
            <x-ui.banner tone="success" dismissible>{{ session('status') }}</x-ui.banner>
        @endif

        <form method="GET" class="ui-card flex flex-col gap-3 p-4 sm:flex-row sm:items-end">
            <div class="min-w-0 flex-1">
                <label class="ui-label" for="bill-q">Search</label>
                <div class="relative mt-1">
                    <x-icons.search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
                    <input id="bill-q" name="q" value="{{ $search }}" placeholder="Bill number or patient" class="ui-input h-10 pl-9 text-sm">
                </div>
            </div>
            <button class="ui-btn-primary h-10">
                <x-icons.search class="h-4 w-4" />
                Search bills
            </button>
            @if($search !== '')
                <a href="{{ route($labType.'.bills.index') }}" class="ui-btn-secondary h-10">Reset</a>
            @endif
        </form>

        <div class="ui-card overflow-hidden">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Bills</p>
                    <h3 class="text-base font-semibold text-ink-900">Recent {{ $labType }} bills</h3>
                </div>
                <p class="text-sm text-ink-500 tabular-nums">{{ $bills->total() }} total</p>
            </div>
            <div class="ui-table-wrap">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th class="ui-th">Bill No</th>
                            <th class="ui-th">Date</th>
                            <th class="ui-th">Patient</th>
                            <th class="ui-th">Doctor</th>
                            <th class="ui-th text-right">Net</th>
                            <th class="ui-th">Status</th>
                            <th class="ui-th">Invoice</th>
                            <th class="ui-th text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($bills as $b)
                            <tr>
                                <td class="ui-td font-medium text-ink-900 tabular-nums">{{ $b->bill_no }}</td>
                                <td class="ui-td tabular-nums text-ink-500">{{ optional($b->bill_date)->format('Y-m-d') ?? '—' }}</td>
                                <td class="ui-td">{{ $b->patient?->name ?? '—' }}</td>
                                <td class="ui-td">{{ $b->doctor?->name ?? '—' }}</td>
                                <td class="ui-td-num">{{ number_format((float)$b->net_amount,2) }}</td>
                                <td class="ui-td"><x-ui.status-pill :status="$b->status" /></td>
                                <td class="ui-td tabular-nums text-ink-500">{{ $b->invoice?->invoice_no ?? '—' }}</td>
                                <td class="ui-td text-right"><a class="ui-link font-medium" href="{{ route($labType.'.bills.show',$b) }}">View</a></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8">
                                    <x-ui.empty-state title="No bills found" description="Try another bill number or patient." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($bills->hasPages())
                <div class="border-t border-ink-200 px-4 py-3">{{ $bills->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
