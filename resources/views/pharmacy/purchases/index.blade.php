<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="ui-kicker">Pharmacy</p>
                <h2 class="mt-1 text-xl font-semibold text-ink-900">Medicine Purchases</h2>
                <p class="mt-1 text-sm text-ink-500">Record supplier purchases and incoming stock.</p>
            </div>
            @can('pharmacy.add')
                <a href="{{ route('pharmacy.purchases.create') }}" class="ui-btn-primary">New Purchase</a>
            @endcan
        </div>
    </x-slot>

    <div class="space-y-4">
        @if(session('status'))
            <x-ui.banner tone="success" dismissible>{{ session('status') }}</x-ui.banner>
        @endif

        <div class="ui-card overflow-hidden">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Purchases</p>
                    <h3 class="text-base font-semibold text-ink-900">Purchase records</h3>
                </div>
                <p class="text-sm text-ink-500 tabular-nums">{{ $purchases->total() }} total</p>
            </div>
            <div class="ui-table-wrap">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th class="ui-th">Purchase No</th>
                            <th class="ui-th">Date</th>
                            <th class="ui-th">Supplier</th>
                            <th class="ui-th text-right">Total</th>
                            <th class="ui-th text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($purchases as $p)
                            <tr>
                                <td class="ui-td font-medium text-ink-900">{{ $p->purchase_no }}</td>
                                <td class="ui-td tabular-nums text-ink-500">{{ optional($p->purchase_date)->format('Y-m-d') ?? '—' }}</td>
                                <td class="ui-td">{{ $p->supplier?->name ?? '—' }}</td>
                                <td class="ui-td-num">{{ number_format((float)$p->total_amount,2) }}</td>
                                <td class="ui-td text-right"><a class="ui-link font-medium" href="{{ route('pharmacy.purchases.show',$p) }}">View</a></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8">
                                    <x-ui.empty-state title="No purchases yet" description="Record a purchase to add stock from a supplier." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($purchases->hasPages())
                <div class="border-t border-ink-200 px-4 py-3">{{ $purchases->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
