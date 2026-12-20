<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="ui-kicker">Finance</p>
                <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">Billing Hub</h1>
                <p class="mt-1 text-sm text-ink-500">Monitor invoice flow, outstanding balances, and recent billing activity.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('billing.invoices.index') }}" class="ui-btn-secondary">View Invoices</a>
                @can('billing.add')
                    <a href="{{ route('billing.invoices.create') }}" class="ui-btn-primary">New Invoice</a>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Billing summary">
            <x-ui.kpi-card label="Total Invoices" :value="number_format((int) $summary['total'])" hint="All invoice records" tone="brand">
                <x-slot name="icon"><svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M9 12h6m-6 4h6M7 3h7l5 5v11a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/></svg></x-slot>
            </x-ui.kpi-card>
            <x-ui.kpi-card label="Outstanding" :value="config('hospital.currency', 'Rs.').' '.number_format((float) $summary['outstanding_sum'], 2)" :hint="number_format((int) $summary['outstanding_count']).' invoices due'" tone="warning">
                <x-slot name="icon"><svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M12 8v4l2.5 2.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg></x-slot>
            </x-ui.kpi-card>
            <x-ui.kpi-card label="Collected" :value="config('hospital.currency', 'Rs.').' '.number_format((float) $summary['collected_sum'], 2)" hint="Net payments received" tone="success">
                <x-slot name="icon"><svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M3 7h18M5 7l1 12h12l1-12M9 11h6"/></svg></x-slot>
            </x-ui.kpi-card>
            <x-ui.kpi-card label="Paid Invoices" :value="number_format((int) $summary['paid_count'])" hint="Fully settled" tone="slate">
                <x-slot name="icon"><svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="m4.5 12.75 6 6 9-13.5"/></svg></x-slot>
            </x-ui.kpi-card>
        </section>

        <section class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <div class="ui-card p-5">
                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-ink-500">Status Mix</p>
                <div class="mt-4 space-y-3">
                    <div class="flex items-center justify-between gap-3"><span class="flex items-center gap-2 text-sm text-ink-700"><span class="h-2 w-2 rounded-full bg-brand-600"></span>Issued</span><span class="text-sm font-semibold text-ink-900 tabular-nums">{{ number_format((int) $summary['issued_count']) }}</span></div>
                    <div class="flex items-center justify-between gap-3"><span class="flex items-center gap-2 text-sm text-ink-700"><span class="h-2 w-2 rounded-full bg-warning"></span>Partially paid</span><span class="text-sm font-semibold text-ink-900 tabular-nums">{{ number_format((int) $summary['partial_count']) }}</span></div>
                    <div class="flex items-center justify-between gap-3"><span class="flex items-center gap-2 text-sm text-ink-700"><span class="h-2 w-2 rounded-full bg-success"></span>Paid</span><span class="text-sm font-semibold text-ink-900 tabular-nums">{{ number_format((int) $summary['paid_count']) }}</span></div>
                    <div class="flex items-center justify-between gap-3"><span class="flex items-center gap-2 text-sm text-ink-700"><span class="h-2 w-2 rounded-full bg-slate-400"></span>Void</span><span class="text-sm font-semibold text-ink-900 tabular-nums">{{ number_format((int) $summary['void_count']) }}</span></div>
                </div>
            </div>

            <div class="ui-card p-5 lg:col-span-2">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold text-ink-900">Outstanding Invoices</h2>
                        <p class="mt-1 text-sm text-ink-500">Highest balances needing follow-up.</p>
                    </div>
                    <a href="{{ route('billing.invoices.index', ['status' => 'partially_paid']) }}" class="text-sm font-medium text-brand-700 hover:text-brand-800">Open list</a>
                </div>
                <div class="mt-4 space-y-3">
                    @forelse($outstandingInvoices as $inv)
                        <a href="{{ route('billing.invoices.show', $inv) }}" class="flex items-center justify-between gap-4 rounded-xl border border-ink-100 px-4 py-3 transition hover:border-brand-200 hover:bg-brand-50/40">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-ink-900">{{ $inv->invoice_no }} <span class="font-normal text-ink-500">· {{ $inv->patient?->name ?: 'Unknown patient' }}</span></p>
                                <p class="mt-0.5 text-xs text-ink-500">{{ optional($inv->invoice_date)->format('Y-m-d') ?: 'No date' }}</p>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="text-sm font-semibold text-danger tabular-nums">{{ config('hospital.currency', 'Rs.') }} {{ number_format((float) $inv->due_amount, 2) }}</p>
                                <p class="text-xs text-ink-500">Due</p>
                            </div>
                        </a>
                    @empty
                        <x-ui.empty-state title="No outstanding invoices" description="All recorded invoices are settled or there are no invoices yet." />
                    @endforelse
                </div>
            </div>
        </section>

        <section class="ui-card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-ink-200 px-4 py-3 sm:px-5">
                <div>
                    <h2 class="text-sm font-semibold text-ink-900">Recent Invoices</h2>
                    <p class="text-xs text-ink-500">Latest billing records.</p>
                </div>
                <a href="{{ route('billing.invoices.index') }}" class="ui-btn-ghost h-9 px-3 text-sm">View all</a>
            </div>
            <div class="ui-table-wrap">
                <table class="ui-table min-w-[860px]">
                    <thead>
                        <tr>
                            <th scope="col" class="ui-th">Invoice</th>
                            <th scope="col" class="ui-th">Patient</th>
                            <th scope="col" class="ui-th">Date</th>
                            <th scope="col" class="ui-th text-right">Net</th>
                            <th scope="col" class="ui-th text-right">Due</th>
                            <th scope="col" class="ui-th">Status</th>
                            <th scope="col" class="ui-th text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink-100 bg-white">
                        @forelse($recentInvoices as $inv)
                            <tr class="hover:bg-slate-50/70">
                                <td class="ui-td whitespace-nowrap font-semibold text-ink-900">{{ $inv->invoice_no }}</td>
                                <td class="ui-td">{{ $inv->patient?->name ?: '—' }}</td>
                                <td class="ui-td whitespace-nowrap tabular-nums text-ink-600">{{ optional($inv->invoice_date)->format('Y-m-d') ?: '—' }}</td>
                                <td class="ui-td whitespace-nowrap text-right tabular-nums">{{ number_format((float) $inv->net_amount, 2) }}</td>
                                <td class="ui-td whitespace-nowrap text-right font-medium tabular-nums {{ (float) $inv->due_amount > 0 ? 'text-danger' : 'text-ink-700' }}">{{ number_format((float) $inv->due_amount, 2) }}</td>
                                <td class="ui-td"><x-ui.status-pill :status="(string) $inv->status" :label="str($inv->status)->replace('_',' ')->title()" /></td>
                                <td class="ui-td text-right"><a class="ui-btn-ghost h-8 px-2.5 text-xs" href="{{ route('billing.invoices.show', $inv) }}">View</a></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10">
                                    <x-ui.empty-state title="No invoices yet" description="Create an invoice to start tracking billing activity.">
                                        @can('billing.add')
                                            <x-slot name="actions"><a href="{{ route('billing.invoices.create') }}" class="ui-btn-primary">New Invoice</a></x-slot>
                                        @endcan
                                    </x-ui.empty-state>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
