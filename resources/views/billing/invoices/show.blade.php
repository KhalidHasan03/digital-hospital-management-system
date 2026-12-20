<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="ui-kicker">Finance / Invoice</p>
                <div class="mt-1 flex flex-wrap items-center gap-2">
                    <h1 class="text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">Invoice {{ $invoice->invoice_no }}</h1>
                    <x-ui.status-pill :status="(string) $invoice->status" :label="str($invoice->status ?: 'unknown')->replace('_',' ')->title()" />
                </div>
                <p class="mt-1 text-sm text-ink-500">Invoice summary, line items, and payment ledger.</p>
            </div>
            <a href="{{ route('billing.invoices.print',$invoice) }}" class="ui-btn-secondary">Print / PDF</a>
        </div>
    </x-slot>

    <div class="space-y-4">
        @if(session('status'))
            <x-ui.banner tone="success">{{ session('status') }}</x-ui.banner>
        @endif

        @if($errors->any())
            <x-ui.banner tone="danger">
                <p class="font-semibold">Please correct the highlighted fields.</p>
                <ul class="mt-1 list-disc pl-5">
                    @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                </ul>
            </x-ui.banner>
        @endif

        <section class="ui-card">
            <div class="ui-card-header">
                <div>
                    <h2 class="text-base font-semibold text-ink-900">Invoice details</h2>
                    <p class="mt-1 text-sm text-ink-500">Patient, source bill, and visit classification.</p>
                </div>
            </div>
            <div class="ui-card-body">
                <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Invoice</dt>
                        <dd class="mt-1.5 text-sm font-semibold text-ink-900 tabular-nums">{{ $invoice->invoice_no }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Bill</dt>
                        <dd class="mt-1.5 text-sm text-ink-900 tabular-nums">{{ $invoice->bill?->bill_no ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Status</dt>
                        <dd class="mt-1.5"><x-ui.status-pill :status="(string) $invoice->status" :label="str($invoice->status ?: 'unknown')->replace('_',' ')->title()" /></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Patient</dt>
                        <dd class="mt-1.5 text-sm text-ink-900">
                            {{ $invoice->patient?->name ?: '—' }}
                            @if($invoice->patient?->patient_no)<span class="text-ink-500 tabular-nums">({{ $invoice->patient?->patient_no }})</span>@endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Date</dt>
                        <dd class="mt-1.5 text-sm text-ink-900 tabular-nums">{{ optional($invoice->invoice_date)->format('Y-m-d') ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Visit</dt>
                        <dd class="mt-1.5 text-sm text-ink-900">{{ strtoupper($invoice->bill?->visit_type ?? '') ?: '—' }}</dd>
                    </div>
                </dl>
            </div>
        </section>

        <section class="ui-card">
            <div class="ui-card-header">
                <div>
                    <h2 class="text-base font-semibold text-ink-900">Invoice items</h2>
                    <p class="mt-1 text-sm text-ink-500">Charge lines and computed totals.</p>
                </div>
            </div>
            <div class="ui-card-body">
                <div class="ui-table-wrap rounded-lg border border-ink-200">
                    <table class="ui-table">
                        <thead>
                            <tr>
                                <th scope="col" class="ui-th">Description</th>
                                <th scope="col" class="ui-th text-right">Qty</th>
                                <th scope="col" class="ui-th text-right">Unit</th>
                                <th scope="col" class="ui-th text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ink-100 bg-white">
                            @forelse($invoice->items as $item)
                                <tr>
                                    <td class="ui-td">{{ $item->description ?: '—' }}</td>
                                    <td class="ui-td-num">{{ $item->quantity }}</td>
                                    <td class="ui-td-num">{{ number_format((float)$item->unit_price,2) }}</td>
                                    <td class="ui-td-num">{{ number_format((float)$item->amount,2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-10">
                                        <x-ui.empty-state title="No invoice items" description="Line items will appear here once charges are added." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <dl class="ml-auto mt-4 max-w-sm space-y-2 text-sm">
                    <div class="flex justify-between gap-6"><dt class="text-ink-500">Subtotal</dt><dd class="font-medium text-ink-900 tabular-nums">{{ number_format((float)$invoice->subtotal,2) }}</dd></div>
                    <div class="flex justify-between gap-6"><dt class="text-ink-500">Discount ({{ $invoice->discount_percent }}%)</dt><dd class="font-medium text-ink-900 tabular-nums">-{{ number_format((float)$invoice->discount_amount,2) }}</dd></div>
                    <div class="flex justify-between gap-6"><dt class="text-ink-500">Tax ({{ $invoice->tax_percent }}%)</dt><dd class="font-medium text-ink-900 tabular-nums">{{ number_format((float)$invoice->tax_amount,2) }}</dd></div>
                    <div class="flex justify-between gap-6 border-t border-ink-200 pt-2"><dt class="font-semibold text-ink-900">Net</dt><dd class="font-semibold text-ink-900 tabular-nums">{{ number_format((float)$invoice->net_amount,2) }}</dd></div>
                    <div class="flex justify-between gap-6"><dt class="text-ink-500">Paid</dt><dd class="font-medium text-ink-900 tabular-nums">{{ number_format((float)$invoice->paid_amount,2) }}</dd></div>
                    <div class="flex justify-between gap-6"><dt class="text-ink-500">Refunded</dt><dd class="font-medium text-ink-900 tabular-nums">{{ number_format((float)$invoice->refund_amount,2) }}</dd></div>
                    <div class="flex justify-between gap-6 border-t border-ink-200 pt-2"><dt class="font-semibold text-ink-900">Due</dt><dd class="font-semibold text-ink-900 tabular-nums">{{ number_format((float)$invoice->due_amount,2) }}</dd></div>
                </dl>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <section class="ui-card">
                <div class="ui-card-header">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900">Record Payment / Refund</h2>
                        <p class="mt-1 text-sm text-ink-500">Post a payment or refund against this invoice.</p>
                    </div>
                </div>
                <div class="ui-card-body">
                    @can('billing.add')
                        <form method="POST" action="{{ route('billing.invoices.payments.store',$invoice) }}" class="space-y-3">
                            @csrf
                            <label class="ui-label">Type
                                <select name="type" class="ui-input mt-1.5 h-11 text-sm"><option value="payment">Payment</option><option value="refund">Refund</option></select>
                            </label>
                            <label class="ui-label">Amount
                                <input name="amount" type="number" step="0.01" min="0.01" class="ui-input mt-1.5 h-11 text-sm tabular-nums" placeholder="Amount" required>
                            </label>
                            <label class="ui-label">Method
                                <select name="method" class="ui-input mt-1.5 h-11 text-sm">@foreach(['cash','card','bank','mobile_banking','other'] as $m)<option value="{{$m}}">{{$m}}</option>@endforeach</select>
                            </label>
                            <label class="ui-label">Paid At
                                <input name="paid_at" type="datetime-local" value="{{ now()->format('Y-m-d\TH:i') }}" class="ui-input mt-1.5 h-11 text-sm tabular-nums">
                            </label>
                            <label class="ui-label">Reference
                                <input name="reference_no" class="ui-input mt-1.5 h-11 text-sm" placeholder="Reference no">
                            </label>
                            <label class="ui-label">Notes
                                <textarea name="notes" class="ui-input mt-1.5 text-sm" placeholder="Notes"></textarea>
                            </label>
                            <button class="ui-btn-primary">Save</button>
                        </form>
                    @else
                        <x-ui.banner tone="warning">No permission.</x-ui.banner>
                    @endcan
                </div>
            </section>

            <section class="ui-card">
                <div class="ui-card-header">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900">Payments</h2>
                        <p class="mt-1 text-sm text-ink-500">Transaction history for this invoice.</p>
                    </div>
                </div>
                <div class="ui-table-wrap">
                    <table class="ui-table">
                        <thead>
                            <tr>
                                <th scope="col" class="ui-th">No</th>
                                <th scope="col" class="ui-th">Type</th>
                                <th scope="col" class="ui-th text-right">Amount</th>
                                <th scope="col" class="ui-th">Method</th>
                                <th scope="col" class="ui-th">At</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ink-100 bg-white">
                            @forelse($invoice->payments as $p)
                                <tr>
                                    <td class="ui-td whitespace-nowrap font-semibold text-ink-900 tabular-nums">{{ $p->payment_no }}</td>
                                    <td class="ui-td"><x-ui.status-pill :status="(string) $p->type" :label="str($p->type ?: 'unknown')->replace('_',' ')->title()" /></td>
                                    <td class="ui-td-num">{{ number_format((float)$p->amount,2) }}</td>
                                    <td class="ui-td text-ink-600">{{ $p->method }}</td>
                                    <td class="ui-td whitespace-nowrap text-ink-600 tabular-nums">{{ optional($p->paid_at)->format('Y-m-d H:i') ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-10">
                                        <x-ui.empty-state title="No payments recorded" description="Payments and refunds will appear here once posted." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
