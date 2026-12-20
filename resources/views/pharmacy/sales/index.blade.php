<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="ui-kicker">Pharmacy</p>
                <h2 class="mt-1 text-xl font-semibold text-ink-900">Pharmacy Sales</h2>
                <p class="mt-1 text-sm text-ink-500">Dispense medicines and track sale invoices.</p>
            </div>
            @can('pharmacy.add')
                <a href="{{ route('pharmacy.sales.create') }}" class="ui-btn-primary">New Sale</a>
            @endcan
        </div>
    </x-slot>

    <div class="space-y-4">
        @if(session('status'))
            <x-ui.banner tone="success" dismissible>{{ session('status') }}</x-ui.banner>
        @endif

        <form method="GET" class="ui-card flex flex-col gap-3 p-4 sm:flex-row sm:items-end">
            <div class="min-w-0 flex-1">
                <label class="ui-label" for="sale-q">Search</label>
                <div class="relative mt-1">
                    <x-icons.search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
                    <input id="sale-q" name="q" value="{{ $search }}" placeholder="Sale number or patient" class="ui-input h-10 pl-9 text-sm">
                </div>
            </div>
            <button class="ui-btn-primary h-10">
                <x-icons.search class="h-4 w-4" />
                Search sales
            </button>
            @if($search !== '')
                <a href="{{ route('pharmacy.sales.index') }}" class="ui-btn-secondary h-10">Reset</a>
            @endif
        </form>

        <div class="ui-card overflow-hidden">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Sales</p>
                    <h3 class="text-base font-semibold text-ink-900">Sale records</h3>
                </div>
                <p class="text-sm text-ink-500 tabular-nums">{{ $sales->total() }} total</p>
            </div>
            <div class="ui-table-wrap">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th class="ui-th">Sale No</th>
                            <th class="ui-th">Date</th>
                            <th class="ui-th">Patient</th>
                            <th class="ui-th">Doctor</th>
                            <th class="ui-th text-right">Net</th>
                            <th class="ui-th">Invoice</th>
                            <th class="ui-th text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($sales as $s)
                            <tr>
                                <td class="ui-td font-medium text-ink-900">{{ $s->sale_no }}</td>
                                <td class="ui-td tabular-nums text-ink-500">{{ optional($s->sale_date)->format('Y-m-d') ?? '—' }}</td>
                                <td class="ui-td">{{ $s->patient?->name ?? '—' }}</td>
                                <td class="ui-td">{{ $s->doctor?->name ?? '—' }}</td>
                                <td class="ui-td-num">{{ number_format((float)$s->net_amount,2) }}</td>
                                <td class="ui-td tabular-nums text-ink-500">{{ $s->invoice?->invoice_no ?? '—' }}</td>
                                <td class="ui-td text-right"><a class="ui-link font-medium" href="{{ route('pharmacy.sales.show',$s) }}">View</a></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8">
                                    <x-ui.empty-state title="No sales found" description="Try another sale number or patient." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($sales->hasPages())
                <div class="border-t border-ink-200 px-4 py-3">{{ $sales->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
