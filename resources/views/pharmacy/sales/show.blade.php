<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="ui-kicker">Pharmacy</p>
                <h2 class="mt-1 text-xl font-semibold text-ink-900">Sale {{ $sale->sale_no }}</h2>
                <p class="mt-1 text-sm text-ink-500">Sale details, dispensed items, and returns.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @can('pharmacy.edit')
                    <a href="{{ route('pharmacy.sales.return.create',$sale) }}" class="ui-btn-danger">Return</a>
                @endcan
                <a href="{{ route('pharmacy.sales.index') }}" class="ui-btn-secondary">Back</a>
            </div>
        </div>
    </x-slot>

    <div class="space-y-4">
        @if(session('status'))
            <x-ui.banner tone="success" dismissible>{{ session('status') }}</x-ui.banner>
        @endif

        <div class="ui-card">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Overview</p>
                    <h3 class="text-base font-semibold text-ink-900">Sale details</h3>
                </div>
                <x-ui.status-pill :status="$sale->status" />
            </div>
            <div class="ui-card-body">
                <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                    <div><dt class="text-ink-500">Sale No</dt><dd class="mt-1 font-medium text-ink-900 tabular-nums">{{ $sale->sale_no }}</dd></div>
                    <div><dt class="text-ink-500">Date</dt><dd class="mt-1 text-ink-900 tabular-nums">{{ optional($sale->sale_date)->format('Y-m-d') ?? '—' }}</dd></div>
                    <div><dt class="text-ink-500">Patient</dt><dd class="mt-1 text-ink-900">{{ $sale->patient?->name ?? '—' }} <span class="text-ink-500">({{ $sale->patient?->patient_no ?? '—' }})</span></dd></div>
                    <div><dt class="text-ink-500">Doctor</dt><dd class="mt-1 text-ink-900">{{ $sale->doctor?->name ?? '—' }}</dd></div>
                    <div><dt class="text-ink-500">Case</dt><dd class="mt-1 text-ink-900">{{ $sale->caseReference?->case_no ?? '—' }}</dd></div>
                    <div><dt class="text-ink-500">Prescription</dt><dd class="mt-1 text-ink-900">{{ $sale->prescription?->prescription_no ?? '—' }}</dd></div>
                    <div><dt class="text-ink-500">Invoice</dt><dd class="mt-1 text-ink-900">@if($sale->invoice)<a class="ui-link" href="{{ route('billing.invoices.show',$sale->invoice) }}">{{ $sale->invoice->invoice_no }}</a>@else — @endif</dd></div>
                    <div><dt class="text-ink-500">Status</dt><dd class="mt-1"><x-ui.status-pill :status="$sale->status" /></dd></div>
                    <div><dt class="text-ink-500">Subtotal</dt><dd class="mt-1 text-ink-900 tabular-nums">{{ number_format((float)$sale->subtotal,2) }}</dd></div>
                    <div><dt class="text-ink-500">Discount</dt><dd class="mt-1 text-ink-900 tabular-nums">{{ number_format((float)$sale->discount_amount,2) }} ({{ number_format((float)$sale->discount_percent,2) }}%)</dd></div>
                    <div><dt class="text-ink-500">Tax</dt><dd class="mt-1 text-ink-900 tabular-nums">{{ number_format((float)$sale->tax_amount,2) }}</dd></div>
                    <div><dt class="text-ink-500">Net</dt><dd class="mt-1 font-semibold text-ink-900 tabular-nums">{{ number_format((float)$sale->net_amount,2) }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-ink-500">Notes</dt><dd class="mt-1 whitespace-pre-line text-ink-900">{{ $sale->notes ?: '—' }}</dd></div>
                </dl>
            </div>
        </div>

        <div class="ui-card overflow-hidden">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Items</p>
                    <h3 class="text-base font-semibold text-ink-900">Dispensed medicines</h3>
                </div>
                <p class="text-sm text-ink-500 tabular-nums">{{ $sale->items->count() }} lines</p>
            </div>
            <div class="ui-table-wrap">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th class="ui-th">Medicine</th>
                            <th class="ui-th">Batch</th>
                            <th class="ui-th text-right">Qty</th>
                            <th class="ui-th text-right">Unit Price</th>
                            <th class="ui-th text-right">Tax%</th>
                            <th class="ui-th text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($sale->items as $item)
                            <tr>
                                <td class="ui-td font-medium text-ink-900">{{ $item->medicine?->name ?? '—' }}</td>
                                <td class="ui-td tabular-nums text-ink-500">{{ $item->batch?->batch_no ?? '—' }}</td>
                                <td class="ui-td-num">{{ number_format((float)$item->quantity,2) }}</td>
                                <td class="ui-td-num">{{ number_format((float)$item->unit_price,2) }}</td>
                                <td class="ui-td-num text-ink-500">{{ number_format((float)$item->tax_percent,2) }}</td>
                                <td class="ui-td-num font-medium">{{ number_format((float)$item->amount,2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8">
                                    <x-ui.empty-state title="No items" description="This sale has no line items." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="ui-card overflow-hidden">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Returns</p>
                    <h3 class="text-base font-semibold text-ink-900">Return history</h3>
                </div>
                <p class="text-sm text-ink-500 tabular-nums">{{ $sale->returns->count() }} returns</p>
            </div>
            <div class="ui-table-wrap">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th class="ui-th">Return No</th>
                            <th class="ui-th">Date</th>
                            <th class="ui-th text-right">Net</th>
                            <th class="ui-th">Refund</th>
                            <th class="ui-th">Reason</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($sale->returns as $ret)
                            <tr>
                                <td class="ui-td font-medium text-ink-900 tabular-nums">{{ $ret->return_no }}</td>
                                <td class="ui-td tabular-nums text-ink-500">{{ optional($ret->return_date)->format('Y-m-d') ?? '—' }}</td>
                                <td class="ui-td-num">{{ number_format((float)$ret->net_amount,2) }}</td>
                                <td class="ui-td tabular-nums text-ink-500">{{ $ret->payment?->payment_no ?? '—' }}</td>
                                <td class="ui-td">{{ $ret->reason ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8">
                                    <x-ui.empty-state title="No returns" description="No items have been returned for this sale." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
