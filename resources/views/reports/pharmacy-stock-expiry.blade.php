<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="ui-kicker">Reports</p>
            <h2 class="mt-1 text-xl font-semibold tracking-tight text-ink-900">Pharmacy Stock & Expiry</h2>
        </div>
    </x-slot>
    <div class="space-y-4">
        <div class="ui-card">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Filters</p>
                    <p class="mt-1 text-sm text-ink-500">Batch availability and expiry window tracking.</p>
                </div>
                <a class="ui-btn-secondary" href="{{ route('reports.index') }}">Back</a>
            </div>
            <div class="ui-card-body">
                <form method="GET" class="flex flex-wrap items-end gap-3">
                    <label class="block">
                        <span class="ui-label">Expiry From</span>
                        <input type="date" name="from" value="{{ $from }}" class="ui-input mt-1">
                    </label>
                    <label class="block">
                        <span class="ui-label">Expiry To</span>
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
                            <th class="ui-th">Medicine</th>
                            <th class="ui-th">Batch</th>
                            <th class="ui-th">Expiry</th>
                            <th class="ui-th text-right">Available</th>
                            <th class="ui-th">In Window</th>
                            <th class="ui-th text-right">Sale Price</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($rows as $r)
                        <tr>
                            <td class="ui-td font-medium text-ink-900">{{ $r['medicine'] }}</td>
                            <td class="ui-td tabular-nums">{{ $r['batch_no'] }}</td>
                            <td class="ui-td tabular-nums text-ink-600">{{ $r['expiry_date'] }}</td>
                            <td class="ui-td-num tabular-nums">{{ $r['available'] }}</td>
                            <td class="ui-td">
                                @if(($r['in_expiry_window'] ?? '') === 'Yes')
                                    <x-ui.status-pill status="warning">Yes</x-ui.status-pill>
                                @else
                                    <span class="text-sm text-ink-500">{{ $r['in_expiry_window'] }}</span>
                                @endif
                            </td>
                            <td class="ui-td-num tabular-nums">{{ number_format((float)$r['sale_price'],2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10">
                                <x-ui.empty-state title="No stock rows found" description="No pharmacy stock matches the selected expiry window." />
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
