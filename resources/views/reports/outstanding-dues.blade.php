<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="ui-kicker">Reports</p>
            <h2 class="mt-1 text-xl font-semibold tracking-tight text-ink-900">Outstanding Dues by Patient</h2>
        </div>
    </x-slot>
    <div class="space-y-4">
        <div class="ui-card">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Filters</p>
                    <p class="mt-1 text-sm text-ink-500">Unpaid and partially paid invoice balances for the selected range.</p>
                </div>
                <a class="ui-btn-secondary" href="{{ route('reports.index') }}">Back</a>
            </div>
            <div class="ui-card-body">
                <form method="GET" class="flex flex-wrap items-end gap-3">
                    <label class="block">
                        <span class="ui-label">From</span>
                        <input type="date" name="from" value="{{ $from }}" class="ui-input mt-1">
                    </label>
                    <label class="block">
                        <span class="ui-label">To</span>
                        <input type="date" name="to" value="{{ $to }}" class="ui-input mt-1">
                    </label>
                    <x-primary-button>Filter</x-primary-button>
                    <div class="ml-auto flex flex-wrap items-center gap-2">
                        <a class="ui-btn-secondary" href="{{ request()->fullUrlWithQuery(['export'=>'csv']) }}">CSV/Excel</a>
                        <a class="ui-btn-secondary" href="{{ request()->fullUrlWithQuery(['export'=>'pdf']) }}">PDF</a>
                    </div>
                </form>
            </div>
        </div>
        <div class="ui-card">
            <div class="ui-table-wrap">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th class="ui-th">Invoice</th>
                            <th class="ui-th">Date</th>
                            <th class="ui-th">Patient</th>
                            <th class="ui-th text-right">Net</th>
                            <th class="ui-th text-right">Paid</th>
                            <th class="ui-th text-right">Due</th>
                            <th class="ui-th">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($rows as $r)
                        <tr>
                            <td class="ui-td font-medium text-ink-900">{{ $r->invoice_no }}</td>
                            <td class="ui-td tabular-nums text-ink-600">{{ optional($r->invoice_date)->format('Y-m-d') ?? '—' }}</td>
                            <td class="ui-td">{{ $r->patient?->name ?? '—' }} <span class="text-ink-400">({{ $r->patient?->uhid ?? '—' }})</span></td>
                            <td class="ui-td-num tabular-nums">{{ number_format((float)$r->net_amount,2) }}</td>
                            <td class="ui-td-num tabular-nums">{{ number_format((float)$r->paid_amount,2) }}</td>
                            <td class="ui-td-num tabular-nums text-danger">{{ number_format((float)$r->due_amount,2) }}</td>
                            <td class="ui-td"><x-ui.status-pill :status="$r->status" /></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10">
                                <x-ui.empty-state title="No outstanding dues" description="No unpaid or partially paid invoices found for the selected range." />
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
