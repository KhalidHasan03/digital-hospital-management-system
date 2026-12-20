<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="ui-kicker">Reports</p>
            <h2 class="mt-1 text-xl font-semibold tracking-tight text-ink-900">Daily Collection by Cashier</h2>
        </div>
    </x-slot>
    <div class="space-y-4">
        <div class="ui-card">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Filters</p>
                    <p class="mt-1 text-sm text-ink-500">Cashier-wise daily collection totals for the selected range.</p>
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
                            <th class="ui-th">Day</th>
                            <th class="ui-th">Cashier</th>
                            <th class="ui-th">Type</th>
                            <th class="ui-th text-right">Count</th>
                            <th class="ui-th text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($rows as $r)
                        <tr>
                            <td class="ui-td tabular-nums">{{ $r->day }}</td>
                            <td class="ui-td">{{ $r->cashier }}</td>
                            <td class="ui-td">{{ $r->type }}</td>
                            <td class="ui-td-num tabular-nums">{{ $r->count }}</td>
                            <td class="ui-td-num tabular-nums">₹{{ number_format((float)$r->total,2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10">
                                <x-ui.empty-state title="No collections for this range" description="Try adjusting the date filters." />
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
