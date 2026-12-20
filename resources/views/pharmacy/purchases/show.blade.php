<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="ui-kicker">Pharmacy</p>
                <h2 class="mt-1 text-xl font-semibold text-ink-900">Purchase {{ $purchase->purchase_no }}</h2>
                <p class="mt-1 text-sm text-ink-500">Supplier purchase details and received items.</p>
            </div>
            <a href="{{ route('pharmacy.purchases.index') }}" class="ui-btn-secondary">Back</a>
        </div>
    </x-slot>

    <div class="space-y-4">
        <div class="ui-card">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Overview</p>
                    <h3 class="text-base font-semibold text-ink-900">Purchase details</h3>
                </div>
            </div>
            <div class="ui-card-body">
                <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                    <div><dt class="text-ink-500">Supplier</dt><dd class="mt-1 font-medium text-ink-900">{{ $purchase->supplier?->name ?? '—' }}</dd></div>
                    <div><dt class="text-ink-500">Date</dt><dd class="mt-1 text-ink-900 tabular-nums">{{ optional($purchase->purchase_date)->format('Y-m-d') ?? '—' }}</dd></div>
                    <div><dt class="text-ink-500">Reference</dt><dd class="mt-1 text-ink-900">{{ $purchase->reference_no ?? '—' }}</dd></div>
                    <div><dt class="text-ink-500">Total</dt><dd class="mt-1 font-semibold text-ink-900 tabular-nums">{{ number_format((float)$purchase->total_amount,2) }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-ink-500">Notes</dt><dd class="mt-1 whitespace-pre-line text-ink-900">{{ $purchase->notes ?: '—' }}</dd></div>
                </dl>
            </div>
        </div>

        <div class="ui-card overflow-hidden">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Items</p>
                    <h3 class="text-base font-semibold text-ink-900">Purchased items</h3>
                </div>
                <p class="text-sm text-ink-500 tabular-nums">{{ $purchase->items->count() }} lines</p>
            </div>
            <div class="ui-table-wrap">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th class="ui-th">Medicine</th>
                            <th class="ui-th">Batch</th>
                            <th class="ui-th">Expiry</th>
                            <th class="ui-th text-right">Qty</th>
                            <th class="ui-th text-right">Purchase</th>
                            <th class="ui-th text-right">Sale</th>
                            <th class="ui-th text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($purchase->items as $i)
                            <tr>
                                <td class="ui-td font-medium text-ink-900">{{ $i->medicine?->name ?? '—' }}</td>
                                <td class="ui-td tabular-nums">{{ $i->batch_no ?? '—' }}</td>
                                <td class="ui-td tabular-nums text-ink-500">{{ optional($i->expiry_date)->format('Y-m-d') ?? '—' }}</td>
                                <td class="ui-td-num">{{ number_format((float)$i->quantity,2) }}</td>
                                <td class="ui-td-num">{{ number_format((float)$i->purchase_price,2) }}</td>
                                <td class="ui-td-num">{{ number_format((float)$i->sale_price,2) }}</td>
                                <td class="ui-td-num font-medium">{{ number_format((float)$i->amount,2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8">
                                    <x-ui.empty-state title="No items" description="This purchase has no line items." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
