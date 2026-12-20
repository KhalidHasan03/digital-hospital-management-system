<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="ui-kicker">Finance</p>
                <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">Invoices</h1>
                <p class="mt-1 text-sm text-ink-500">Search, filter, and review invoice balances.</p>
            </div>
            @can('billing.add')
                <a href="{{ route('billing.invoices.create') }}" class="ui-btn-primary">New Invoice</a>
            @endcan
        </div>
    </x-slot>

    <div class="space-y-4">
        @if(session('status'))
            <x-ui.banner tone="success">{{ session('status') }}</x-ui.banner>
        @endif

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2" aria-label="Invoice summary">
            <div class="ui-card p-4">
                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Outstanding invoices</p>
                <p class="mt-1.5 text-lg font-semibold text-ink-900 tabular-nums">{{ $outstandingCount }}</p>
            </div>
            <div class="ui-card p-4">
                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Total due</p>
                <p class="mt-1.5 text-lg font-semibold text-ink-900 tabular-nums">{{ number_format((float)$outstandingSum, 2) }}</p>
            </div>
        </section>

        <section class="ui-card" aria-label="Filter invoices">
            <form method="GET" class="ui-card-body grid grid-cols-1 gap-3 sm:grid-cols-[minmax(0,1fr)_12rem_auto_auto] sm:items-center">
                <label class="ui-label min-w-0">Search
                    <span class="relative mt-1.5 block">
                        <x-icons.search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
                        <input name="q" value="{{ $search }}" placeholder="Search invoice or patient" class="ui-input h-10 pl-9 text-sm" />
                    </span>
                </label>
                <label class="ui-label">Status
                    <span class="relative mt-1.5 block">
                        <select name="status" class="ui-input ui-select-custom h-10 appearance-none pr-9 text-sm">
                            <option value="">All statuses</option>
                            @foreach(['issued','partially_paid','paid','void'] as $s)
                                <option value="{{$s}}" @selected($status===$s)>{{$s}}</option>
                            @endforeach
                        </select>
                        <x-icons.chevron-down class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
                    </span>
                </label>
                <button class="ui-btn-primary h-10"><x-icons.search class="h-4 w-4" />Filter</button>
                @if($search !== '' || $status !== '')
                    <a href="{{ route('billing.invoices.index') }}" class="ui-btn-secondary h-10"><x-icons.close class="h-4 w-4" />Reset</a>
                @endif
            </form>
        </section>

        <section class="ui-card overflow-hidden" aria-label="Invoice records">
            <div class="ui-card-header">
                <div>
                    <h2 class="text-base font-semibold text-ink-900">Invoice register</h2>
                    <p class="mt-1 text-sm text-ink-500">Issued bills, receipts, and outstanding balances.</p>
                </div>
            </div>
            <div class="ui-table-wrap">
                <table class="ui-table min-w-[960px]">
                    <thead>
                        <tr>
                            <th scope="col" class="ui-th">Invoice</th>
                            <th scope="col" class="ui-th">Bill</th>
                            <th scope="col" class="ui-th">Patient</th>
                            <th scope="col" class="ui-th">Date</th>
                            <th scope="col" class="ui-th text-right">Net</th>
                            <th scope="col" class="ui-th text-right">Paid</th>
                            <th scope="col" class="ui-th text-right">Due</th>
                            <th scope="col" class="ui-th">Status</th>
                            <th scope="col" class="ui-th text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink-100 bg-white">
                        @foreach($invoices as $inv)
                            <tr class="hover:bg-slate-50/70">
                                <td class="ui-td whitespace-nowrap font-semibold text-ink-900">{{ $inv->invoice_no }}</td>
                                <td class="ui-td whitespace-nowrap text-ink-600">{{ $inv->bill?->bill_no ?: '—' }}</td>
                                <td class="ui-td font-medium text-ink-800">{{ $inv->patient?->name ?: '—' }} <span class="text-xs text-ink-500 tabular-nums">({{ $inv->patient?->patient_no ?: '—' }})</span></td>
                                <td class="ui-td whitespace-nowrap text-ink-600 tabular-nums">{{ optional($inv->invoice_date)->format('Y-m-d') ?: '—' }}</td>
                                <td class="ui-td-num">{{ number_format((float)$inv->net_amount,2) }}</td>
                                <td class="ui-td-num">{{ number_format((float)$inv->paid_amount - (float)$inv->refund_amount,2) }}</td>
                                <td class="ui-td-num {{ (float) $inv->due_amount > 0 ? 'text-danger' : '' }}">{{ number_format((float)$inv->due_amount,2) }}</td>
                                <td class="ui-td"><x-ui.status-pill :status="(string) $inv->status" :label="str($inv->status ?: 'unknown')->replace('_',' ')->title()" /></td>
                                <td class="ui-td text-right"><a class="ui-btn-secondary h-8 px-2.5 text-xs" href="{{ route('billing.invoices.show',$inv) }}">View</a></td>
                            </tr>
                        @endforeach
                        @if($invoices->isEmpty())
                            <tr>
                                <td colspan="9" class="px-5 py-10">
                                    <x-ui.empty-state title="No invoices found" description="Try changing the search term or invoice status.">
                                        <x-slot name="icon"><x-icons.receipt class="h-5 w-5" /></x-slot>
                                        @can('billing.add')
                                            <x-slot name="actions"><a href="{{ route('billing.invoices.create') }}" class="ui-btn-primary">New Invoice</a></x-slot>
                                        @endcan
                                    </x-ui.empty-state>
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
            @if($invoices->hasPages())
                <div class="border-t border-ink-200 px-4 py-3 sm:px-5">{{ $invoices->links() }}</div>
            @endif
        </section>
    </div>
</x-app-layout>
