<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="ui-kicker">Pharmacy</p>
                <h2 class="mt-1 text-xl font-semibold text-ink-900">{{ $medicine->name }}</h2>
                <p class="mt-1 text-sm text-ink-500">Medicine details, stock batches, and availability.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('pharmacy.medicines.edit',$medicine) }}" class="ui-btn-secondary">Edit</a>
                <a href="{{ route('pharmacy.medicines.index') }}" class="ui-btn-secondary">Back</a>
            </div>
        </div>
    </x-slot>

    <div class="space-y-4">
        @if(session('status'))
            <x-ui.banner tone="success" dismissible>{{ session('status') }}</x-ui.banner>
        @endif
        @if($errors->any())
            <x-ui.banner tone="danger" title="Please fix the following:">
                <ul class="list-disc space-y-1 pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </x-ui.banner>
        @endif

        <div class="ui-card">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Overview</p>
                    <h3 class="text-base font-semibold text-ink-900">Medicine information</h3>
                </div>
                @if($medicine->is_active)
                    <x-ui.status-pill status="active" label="Active" />
                @else
                    <x-ui.status-pill status="inactive" label="Inactive" />
                @endif
            </div>
            <div class="ui-card-body">
                <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                    <div><dt class="text-ink-500">Name</dt><dd class="mt-1 font-medium text-ink-900">{{ $medicine->name }}</dd></div>
                    <div><dt class="text-ink-500">Generic</dt><dd class="mt-1 text-ink-900">{{ $medicine->generic_name ?? '—' }}</dd></div>
                    <div><dt class="text-ink-500">Category</dt><dd class="mt-1 text-ink-900">{{ $medicine->category?->name ?? '—' }}</dd></div>
                    <div><dt class="text-ink-500">Company</dt><dd class="mt-1 text-ink-900">{{ $medicine->company?->name ?? '—' }}</dd></div>
                    <div><dt class="text-ink-500">Unit</dt><dd class="mt-1 text-ink-900">{{ $medicine->unit ?? '—' }}</dd></div>
                    <div><dt class="text-ink-500">Selling Price</dt><dd class="mt-1 font-medium text-ink-900 tabular-nums">{{ number_format((float)$medicine->selling_price,2) }}</dd></div>
                    <div><dt class="text-ink-500">Tax %</dt><dd class="mt-1 text-ink-900 tabular-nums">{{ number_format((float)$medicine->tax_percent,2) }}</dd></div>
                    <div><dt class="text-ink-500">Min Stock</dt><dd class="mt-1 text-ink-900 tabular-nums">{{ $medicine->min_stock_level }}</dd></div>
                </dl>
            </div>
        </div>

        @can('pharmacy.add')
        <div class="ui-card">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Stock</p>
                    <h3 class="text-base font-semibold text-ink-900">Add batch / stock</h3>
                </div>
            </div>
            <div class="ui-card-body">
                <form method="POST" action="{{ route('pharmacy.medicines.batches.store',$medicine) }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @csrf
                    <div>
                        <label class="ui-label" for="batch_no">Batch No <span class="text-danger">*</span></label>
                        <input name="batch_no" id="batch_no" class="ui-input mt-1" required>
                    </div>
                    <div>
                        <label class="ui-label" for="expiry_date">Expiry Date</label>
                        <input type="date" name="expiry_date" id="expiry_date" class="ui-input mt-1">
                    </div>
                    <div>
                        <label class="ui-label" for="purchase_price">Purchase Price</label>
                        <input type="number" step="0.01" min="0" name="purchase_price" id="purchase_price" value="0" class="ui-input mt-1">
                    </div>
                    <div>
                        <label class="ui-label" for="sale_price">Sale Price <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0" name="sale_price" id="sale_price" value="{{ $medicine->selling_price }}" class="ui-input mt-1" required>
                    </div>
                    <div>
                        <label class="ui-label" for="batch_tax_percent">Tax %</label>
                        <input type="number" step="0.01" min="0" name="tax_percent" id="batch_tax_percent" value="{{ $medicine->tax_percent }}" class="ui-input mt-1">
                    </div>
                    <div>
                        <label class="ui-label" for="stock_qty">Stock Qty <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0" name="stock_qty" id="stock_qty" value="0" class="ui-input mt-1" required>
                    </div>
                    <div class="flex items-end">
                        <label class="flex items-center gap-2 text-sm text-ink-700">
                            <input type="checkbox" name="is_active" value="1" class="rounded border-ink-300 text-brand-700 focus:ring-brand-500/25" checked>
                            <span>Active</span>
                        </label>
                    </div>
                    <div class="sm:col-span-2 lg:col-span-3 flex items-center gap-3 border-t border-ink-200 pt-4">
                        <button class="ui-btn-primary">Add Batch</button>
                    </div>
                </form>
            </div>
        </div>
        @endcan

        <div class="ui-card overflow-hidden">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Batches</p>
                    <h3 class="text-base font-semibold text-ink-900">Stock batches</h3>
                </div>
                <p class="text-sm text-ink-500 tabular-nums">{{ $medicine->batches->count() }} batches</p>
            </div>
            <div class="ui-table-wrap">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th class="ui-th">Batch</th>
                            <th class="ui-th">Expiry</th>
                            <th class="ui-th text-right">Purchase</th>
                            <th class="ui-th text-right">Sale</th>
                            <th class="ui-th text-right">Tax%</th>
                            <th class="ui-th text-right">Stock</th>
                            <th class="ui-th text-right">Sold</th>
                            <th class="ui-th text-right">Available</th>
                            <th class="ui-th">Active</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($medicine->batches as $b)
                            @php $avail = (float)$b->stock_qty - (float)$b->sold_qty; @endphp
                            <tr>
                                <td class="ui-td font-medium text-ink-900 tabular-nums">{{ $b->batch_no }}</td>
                                <td class="ui-td tabular-nums text-ink-500">{{ optional($b->expiry_date)->format('Y-m-d') ?? '—' }}</td>
                                <td class="ui-td-num">{{ number_format((float)$b->purchase_price,2) }}</td>
                                <td class="ui-td-num">{{ number_format((float)$b->sale_price,2) }}</td>
                                <td class="ui-td-num text-ink-500">{{ number_format((float)$b->tax_percent,2) }}</td>
                                <td class="ui-td-num text-ink-500">{{ number_format((float)$b->stock_qty,2) }}</td>
                                <td class="ui-td-num text-ink-500">{{ number_format((float)$b->sold_qty,2) }}</td>
                                <td class="ui-td-num {{ $avail <= 0 ? 'text-danger font-semibold' : '' }}">{{ number_format($avail,2) }}</td>
                                <td class="ui-td">
                                    @if($b->is_active)
                                        <x-ui.status-pill status="active" label="Yes" />
                                    @else
                                        <x-ui.status-pill status="inactive" label="No" />
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-8">
                                    <x-ui.empty-state title="No batches yet" description="Add a batch to track stock for this medicine." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
