<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="ui-kicker">Pharmacy</p>
                <h2 class="mt-1 text-xl font-semibold text-ink-900">Medicines</h2>
                <p class="mt-1 text-sm text-ink-500">Manage medicine catalog, pricing, and stock levels.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @can('pharmacy.add')
                    <a href="{{ route('pharmacy.medicines.create') }}" class="ui-btn-primary">Add Medicine</a>
                @endcan
                <a href="{{ route('pharmacy.purchases.index') }}" class="ui-btn-secondary">Purchases</a>
                <a href="{{ route('pharmacy.sales.index') }}" class="ui-btn-secondary">Sales</a>
                <a href="{{ route('pharmacy.alerts.index') }}" class="ui-btn-secondary border-warning/30 text-warning hover:bg-warning-soft">Alerts</a>
            </div>
        </div>
    </x-slot>

    <div class="space-y-4">
        @if(session('status'))
            <x-ui.banner tone="success" dismissible>{{ session('status') }}</x-ui.banner>
        @endif

        <form method="GET" class="ui-card flex flex-col gap-3 p-4 sm:flex-row sm:items-end">
            <div class="min-w-0 flex-1">
                <label class="ui-label" for="med-q">Search</label>
                <div class="relative mt-1">
                    <x-icons.search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
                    <input id="med-q" name="q" value="{{ $search }}" placeholder="Medicine or generic name" class="ui-input h-10 pl-9 text-sm">
                </div>
            </div>
            <button class="ui-btn-primary h-10">
                <x-icons.search class="h-4 w-4" />
                Search medicines
            </button>
            @if($search !== '')
                <a href="{{ route('pharmacy.medicines.index') }}" class="ui-btn-secondary h-10">Reset</a>
            @endif
        </form>

        <div class="ui-card overflow-hidden">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Catalog</p>
                    <h3 class="text-base font-semibold text-ink-900">Medicine list</h3>
                </div>
                <p class="text-sm text-ink-500 tabular-nums">{{ $medicines->total() }} total</p>
            </div>
            <div class="ui-table-wrap">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th class="ui-th">Name</th>
                            <th class="ui-th">Category</th>
                            <th class="ui-th">Company</th>
                            <th class="ui-th text-right">Price</th>
                            <th class="ui-th text-right">Stock</th>
                            <th class="ui-th text-right">Reorder</th>
                            <th class="ui-th">Active</th>
                            <th class="ui-th text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($medicines as $m)
                            @php $stock = (float)($m->stock_on_hand ?? 0) - (float)($m->sold_on_hand ?? 0); $threshold = (int)($m->reorder_level ?: $m->min_stock_level); $low = $stock <= $threshold; @endphp
                            <tr>
                                <td class="ui-td">
                                    <div class="font-medium text-ink-900">{{ $m->name }}</div>
                                    @if($m->generic_name)<div class="text-xs text-ink-500">{{ $m->generic_name }}</div>@endif
                                </td>
                                <td class="ui-td">{{ $m->category?->name ?? '—' }}</td>
                                <td class="ui-td">{{ $m->company?->name ?? '—' }}</td>
                                <td class="ui-td-num">{{ number_format((float)$m->selling_price,2) }}</td>
                                <td class="ui-td-num {{ $low ? 'text-danger font-semibold' : '' }}">{{ number_format($stock,2) }}</td>
                                <td class="ui-td-num text-ink-500">{{ $threshold }}</td>
                                <td class="ui-td">
                                    @if($m->is_active)
                                        <x-ui.status-pill status="active" label="Yes" />
                                    @else
                                        <x-ui.status-pill status="inactive" label="No" />
                                    @endif
                                </td>
                                <td class="ui-td text-right"><a class="ui-link font-medium" href="{{ route('pharmacy.medicines.show',$m) }}">View</a></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8">
                                    <x-ui.empty-state title="No medicines found" description="Try a different medicine or generic name." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($medicines->hasPages())
                <div class="border-t border-ink-200 px-4 py-3">{{ $medicines->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
