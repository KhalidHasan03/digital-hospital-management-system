<x-app-layout>
    <x-slot name="header">
        <div class="min-w-0">
            <p class="ui-kicker">Blood Bank</p>
            <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">Blood Bank</h1>
            <p class="mt-1 text-sm text-ink-500">Review stock by group and issued blood records.</p>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if(session('status'))
                <x-ui.banner tone="success">{{ session('status') }}</x-ui.banner>
            @endif

            <div class="ui-card">
                <div class="ui-card-header">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900">Stock by Blood Group</h2>
                        <p class="mt-1 text-sm text-ink-500">Available bags per group.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        @can('blood-bank.add')<a href="{{ route('blood-bank.donors.index') }}" class="ui-btn-secondary">Donors/Bags</a>@endcan
                        @can('blood-bank.add')<a href="{{ route('blood-bank.issues.create') }}" class="ui-btn-primary">Issue Blood</a>@endcan
                    </div>
                </div>
                <div class="ui-card-body">
                    <div class="flex flex-wrap gap-2">
                        @forelse($stock as $g)
                            @php($groupStyles = [
                                'A+' => 'border-rose-300 bg-rose-50 text-rose-700',
                                'A-' => 'border-orange-300 bg-orange-50 text-orange-700',
                                'B+' => 'border-amber-300 bg-amber-50 text-amber-700',
                                'B-' => 'border-emerald-300 bg-emerald-50 text-emerald-700',
                                'AB+' => 'border-sky-300 bg-sky-50 text-sky-700',
                                'AB-' => 'border-indigo-300 bg-indigo-50 text-indigo-700',
                                'O+' => 'border-violet-300 bg-violet-50 text-violet-700',
                                'O-' => 'border-cyan-300 bg-cyan-50 text-cyan-700',
                            ][$g->name] ?? 'border-ink-200 bg-slate-50/70 text-ink-700')
                            <span class="inline-flex items-center gap-2 rounded-lg border px-3 py-2 text-sm {{ $groupStyles }}">
                                <span class="text-sm font-bold uppercase tracking-wide">{{ $g->name }}</span>
                                <span class="font-semibold tabular-nums">{{ $g->available_bags_count }}</span>
                            </span>
                        @empty
                            <p class="text-sm text-ink-500">No blood groups configured yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="ui-card overflow-hidden">
                <div class="ui-card-header">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900">Blood Issues</h2>
                        <p class="mt-1 text-sm text-ink-500">Issued bags and linked invoices.</p>
                    </div>
                    <span class="ui-pill ui-pill-neutral tabular-nums">{{ $issues->total() }}</span>
                </div>
                <div class="ui-table-wrap">
                    <table class="ui-table min-w-[820px]">
                        <thead><tr><th scope="col" class="ui-th">Issue</th><th scope="col" class="ui-th">Date</th><th scope="col" class="ui-th">Patient</th><th scope="col" class="ui-th text-right">Net</th><th scope="col" class="ui-th">Invoice</th></tr></thead>
                        <tbody class="divide-y divide-ink-100 bg-white">
                            @forelse($issues as $i)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="ui-td"><a class="ui-link text-sm font-semibold" href="{{ route('blood-bank.issues.show', $i) }}">{{ $i->issue_no }}</a></td>
                                    <td class="ui-td whitespace-nowrap tabular-nums">{{ $i->issue_date?->format('Y-m-d') }}</td>
                                    <td class="ui-td">{{ $i->patient?->name }} ({{ $i->patient?->uhid }})</td>
                                    <td class="ui-td-num">{{ number_format((float)$i->net_amount,2) }}</td>
                                    <td class="ui-td">
                                        @if($i->invoice)<a class="ui-link text-sm font-semibold" href="{{ route('billing.invoices.show', $i->invoice) }}">{{ $i->invoice->invoice_no }}</a>@endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-10"><x-ui.empty-state title="No blood issues" description="Issued blood records will be listed here." /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-ink-200 px-4 py-3">{{ $issues->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
