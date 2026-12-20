<x-app-layout>
    <x-slot name="header">
        <div class="min-w-0">
            <p class="ui-kicker">Blood Bank</p>
            <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">Blood Issue {{ $issue->issue_no }}</h1>
            <p class="mt-1 text-sm text-ink-500">Issue summary and the bags that were dispatched.</p>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if(session('status'))
                <x-ui.banner tone="success">{{ session('status') }}</x-ui.banner>
            @endif

            <div class="ui-card">
                <div class="ui-card-header">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900">Issue details</h2>
                        <p class="mt-1 text-sm text-ink-500">Patient, case and billing reference for this issue.</p>
                    </div>
                </div>
                <div class="ui-card-body">
                    <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="ui-kicker">Patient</dt>
                            <dd class="mt-1 font-medium text-ink-900">{{ $issue->patient?->name }} ({{ $issue->patient?->uhid }})</dd>
                        </div>
                        <div>
                            <dt class="ui-kicker">Date</dt>
                            <dd class="mt-1 text-ink-800 tabular-nums">{{ $issue->issue_date?->format('Y-m-d') }}</dd>
                        </div>
                        <div>
                            <dt class="ui-kicker">Case</dt>
                            <dd class="mt-1 text-ink-800">{{ $issue->caseReference?->case_no ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="ui-kicker">Doctor</dt>
                            <dd class="mt-1 text-ink-800">{{ $issue->doctor?->name ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="ui-kicker">Net</dt>
                            <dd class="mt-1 text-base font-semibold text-ink-900 tabular-nums">{{ number_format((float)$issue->net_amount,2) }}</dd>
                        </div>
                        <div>
                            <dt class="ui-kicker">Invoice</dt>
                            <dd class="mt-1">@if($issue->invoice)<a class="ui-link text-sm font-semibold" href="{{ route('billing.invoices.show', $issue->invoice) }}">{{ $issue->invoice->invoice_no }}</a>@endif</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <div class="ui-card overflow-hidden">
                <div class="ui-card-header">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900">Issued bags</h2>
                        <p class="mt-1 text-sm text-ink-500">Bag-level details for this issue.</p>
                    </div>
                </div>
                <div class="ui-table-wrap">
                    <table class="ui-table min-w-[680px]">
                        <thead><tr><th scope="col" class="ui-th">Bag</th><th scope="col" class="ui-th">Group</th><th scope="col" class="ui-th">Component</th><th scope="col" class="ui-th text-right">Amount</th></tr></thead>
                        <tbody class="divide-y divide-ink-100 bg-white">
                            @forelse($issue->items as $item)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="ui-td font-medium text-ink-900">{{ $item->bag?->bag_no }}</td>
                                    <td class="ui-td"><span class="ui-pill ui-pill-info">{{ $item->bag?->bloodGroup?->name }}</span></td>
                                    <td class="ui-td">{{ $item->bag?->component?->name }}</td>
                                    <td class="ui-td-num">{{ number_format((float)$item->amount,2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-5 py-10"><x-ui.empty-state title="No bags on this issue" description="Issued bags will be listed here." /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-ink-200 px-5 py-3">
                    <a href="{{ route('blood-bank.index') }}" class="ui-link text-sm font-semibold">Back</a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
