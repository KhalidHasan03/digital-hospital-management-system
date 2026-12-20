<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="ui-kicker">Laboratory</p>
                <h2 class="mt-1 text-xl font-semibold text-ink-900">{{ ucfirst($labType) }} Bill {{ $labBill->bill_no }}</h2>
                <p class="mt-1 text-sm text-ink-500">Bill details, test results, and report output.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route($labType.'.bills.report.pdf',$labBill) }}" class="ui-btn-secondary">Report PDF</a>
                <a href="{{ route($labType.'.bills.index') }}" class="ui-btn-secondary">Back</a>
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
                    <h3 class="text-base font-semibold text-ink-900">Bill details</h3>
                </div>
                <x-ui.status-pill :status="$labBill->status" />
            </div>
            <div class="ui-card-body">
                <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                    <div><dt class="text-ink-500">Patient</dt><dd class="mt-1 font-medium text-ink-900">{{ $labBill->patient?->name }} <span class="font-normal text-ink-500">({{ $labBill->patient?->patient_no }})</span></dd></div>
                    <div><dt class="text-ink-500">Date</dt><dd class="mt-1 text-ink-900 tabular-nums">{{ optional($labBill->bill_date)->format('Y-m-d') ?? '—' }}</dd></div>
                    <div><dt class="text-ink-500">Doctor</dt><dd class="mt-1 text-ink-900">{{ $labBill->doctor?->name ?? '—' }}</dd></div>
                    <div><dt class="text-ink-500">Case</dt><dd class="mt-1 text-ink-900">{{ $labBill->caseReference?->case_no ?? '—' }}</dd></div>
                    <div><dt class="text-ink-500">Prescription</dt><dd class="mt-1 text-ink-900">{{ $labBill->prescription?->prescription_no ?? '—' }}</dd></div>
                    <div><dt class="text-ink-500">TPA</dt><dd class="mt-1 text-ink-900">{{ $labBill->tpa_enabled ? ($labBill->tpaOrganization?->name ?? 'Yes') : 'No' }}</dd></div>
                    <div><dt class="text-ink-500">Invoice</dt><dd class="mt-1 text-ink-900">@if($labBill->invoice)<a class="ui-link" href="{{ route('billing.invoices.show',$labBill->invoice) }}">{{ $labBill->invoice->invoice_no }}</a>@else — @endif</dd></div>
                    <div><dt class="text-ink-500">Status</dt><dd class="mt-1"><x-ui.status-pill :status="$labBill->status" /></dd></div>
                    <div><dt class="text-ink-500">Subtotal</dt><dd class="mt-1 text-ink-900 tabular-nums">{{ number_format((float)$labBill->subtotal,2) }}</dd></div>
                    <div><dt class="text-ink-500">Discount</dt><dd class="mt-1 text-ink-900 tabular-nums">{{ number_format((float)$labBill->discount_amount,2) }} ({{ number_format((float)$labBill->discount_percent,2) }}%)</dd></div>
                    <div><dt class="text-ink-500">Net</dt><dd class="mt-1 font-semibold text-ink-900 tabular-nums">{{ number_format((float)$labBill->net_amount,2) }}</dd></div>
                    <div><dt class="text-ink-500">Notes</dt><dd class="mt-1 whitespace-pre-line text-ink-900">{{ $labBill->notes ?: '—' }}</dd></div>
                </dl>
            </div>
        </div>

        <form method="POST" action="{{ route($labType.'.bills.results.store',$labBill) }}" class="space-y-4">
            @csrf
            @foreach($labBill->items as $item)
                <div class="ui-card overflow-hidden">
                    <div class="ui-card-header">
                        <div>
                            <p class="ui-kicker">Test item</p>
                            <h3 class="text-base font-semibold text-ink-900">{{ $item->test_name }}</h3>
                        </div>
                        <div class="min-w-[10rem]">
                            <label class="ui-label sr-only" for="report_status_{{ $item->id }}">Report status</label>
                            <select name="items[{{ $item->id }}][report_status]" id="report_status_{{ $item->id }}" class="ui-input">
                                @foreach(['pending','collected','reported'] as $s)
                                    <option value="{{$s}}" @selected($item->report_status===$s)>{{ ucfirst($s) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="ui-card-body space-y-4">
                        @if($item->results->count())
                            <div class="ui-table-wrap rounded-xl border border-ink-200">
                                <table class="ui-table">
                                    <thead>
                                        <tr>
                                            <th class="ui-th">Parameter</th>
                                            <th class="ui-th">Reference</th>
                                            <th class="ui-th">Unit</th>
                                            <th class="ui-th">Result</th>
                                            <th class="ui-th">Remark</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($item->results as $r)
                                            <tr>
                                                <td class="ui-td font-medium text-ink-900">{{ $r->parameter_name }}</td>
                                                <td class="ui-td text-ink-500">{{ $r->reference_range ?? '—' }}</td>
                                                <td class="ui-td text-ink-500">{{ $r->unit ?? '—' }}</td>
                                                <td class="ui-td"><input name="items[{{ $item->id }}][results][{{ $r->id }}][result_value]" value="{{ old("items.$item->id.results.$r->id.result_value",$r->result_value) }}" class="ui-input w-full"></td>
                                                <td class="ui-td"><input name="items[{{ $item->id }}][results][{{ $r->id }}][remark]" value="{{ old("items.$item->id.results.$r->id.remark",$r->remark) }}" class="ui-input w-full"></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <x-ui.empty-state title="No parameters" description="This test has no parameter rows to capture." />
                        @endif
                        <div>
                            <label class="ui-label" for="result_notes_{{ $item->id }}">Result Notes</label>
                            <textarea name="items[{{ $item->id }}][result_notes]" id="result_notes_{{ $item->id }}" rows="2" class="ui-input mt-1">{{ old("items.$item->id.result_notes",$item->result_notes) }}</textarea>
                        </div>
                    </div>
                </div>
            @endforeach

            @can($labType.'.edit')
                <div class="flex items-center gap-3">
                    <button class="ui-btn-primary">Save Results</button>
                </div>
            @endcan
        </form>
    </div>
</x-app-layout>
