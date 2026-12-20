<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="ui-kicker">Pharmacy</p>
                <h2 class="mt-1 text-xl font-semibold text-ink-900">Stock Alerts</h2>
                <p class="mt-1 text-sm text-ink-500">Monitor low stock, near-expiry, and expired batches.</p>
            </div>
            <a href="{{ route('pharmacy.medicines.index') }}" class="ui-btn-secondary">Medicines</a>
        </div>
    </x-slot>

    <div class="space-y-4">
        <div class="ui-card overflow-hidden">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker text-danger">Action needed</p>
                    <h3 class="text-base font-semibold text-ink-900">Low stock / reorder</h3>
                </div>
                <span class="ui-pill ui-pill-danger tabular-nums">{{ $lowStock->count() }} items</span>
            </div>
            <div class="ui-table-wrap">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th class="ui-th">Medicine</th>
                            <th class="ui-th text-right">Available</th>
                            <th class="ui-th text-right">Min</th>
                            <th class="ui-th text-right">Reorder</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($lowStock as $m)
                            @php $avail = (float)($m->stock_on_hand ?? 0) - (float)($m->sold_on_hand ?? 0); @endphp
                            <tr>
                                <td class="ui-td font-medium text-ink-900">
                                    <a class="ui-link" href="{{ route('pharmacy.medicines.show',$m) }}">{{ $m->name }}</a>
                                </td>
                                <td class="ui-td-num text-danger">{{ number_format($avail,2) }}</td>
                                <td class="ui-td-num text-ink-500">{{ $m->min_stock_level }}</td>
                                <td class="ui-td-num text-ink-500">{{ $m->reorder_level }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8">
                                    <x-ui.empty-state title="No low-stock medicines" description="All tracked medicines are above their reorder thresholds." />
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
                    <p class="ui-kicker text-warning">Expiring soon</p>
                    <h3 class="text-base font-semibold text-ink-900">Near expiry (next 30 days)</h3>
                </div>
                <span class="ui-pill ui-pill-warning tabular-nums">{{ $nearExpiry->count() }} batches</span>
            </div>
            <div class="ui-table-wrap">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th class="ui-th">Medicine</th>
                            <th class="ui-th">Batch</th>
                            <th class="ui-th">Expiry</th>
                            <th class="ui-th text-right">Available</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($nearExpiry as $b)
                            <tr>
                                <td class="ui-td font-medium text-ink-900">{{ $b->medicine?->name ?? '—' }}</td>
                                <td class="ui-td tabular-nums">{{ $b->batch_no ?? '—' }}</td>
                                <td class="ui-td tabular-nums text-warning">{{ optional($b->expiry_date)->format('Y-m-d') ?? '—' }}</td>
                                <td class="ui-td-num">{{ number_format((float)$b->stock_qty - (float)$b->sold_qty,2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8">
                                    <x-ui.empty-state title="No near-expiry batches" description="No batches are expiring in the next 30 days." />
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
                    <p class="ui-kicker text-ink-500">Expired</p>
                    <h3 class="text-base font-semibold text-ink-900">Expired (still in stock)</h3>
                </div>
                <span class="ui-pill ui-pill-neutral tabular-nums">{{ $expired->count() }} batches</span>
            </div>
            <div class="ui-table-wrap">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th class="ui-th">Medicine</th>
                            <th class="ui-th">Batch</th>
                            <th class="ui-th">Expiry</th>
                            <th class="ui-th text-right">Available</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($expired as $b)
                            <tr>
                                <td class="ui-td font-medium text-ink-900">{{ $b->medicine?->name ?? '—' }}</td>
                                <td class="ui-td tabular-nums">{{ $b->batch_no ?? '—' }}</td>
                                <td class="ui-td"><x-ui.status-pill status="expired" :label="optional($b->expiry_date)->format('Y-m-d') ?? '—'" /></td>
                                <td class="ui-td-num">{{ number_format((float)$b->stock_qty - (float)$b->sold_qty,2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8">
                                    <x-ui.empty-state title="No expired stock" description="No expired batches are currently in stock." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
