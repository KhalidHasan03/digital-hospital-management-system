<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="ui-kicker">Pharmacy</p>
            <h2 class="mt-1 text-xl font-semibold text-ink-900">Return Sale {{ $sale->sale_no }}</h2>
            <p class="mt-1 text-sm text-ink-500">Process a medicine return and refund for this sale.</p>
        </div>
    </x-slot>

    <div class="max-w-5xl">
        <div class="ui-card">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Return entry</p>
                    <h3 class="text-base font-semibold text-ink-900">Select quantities to return</h3>
                </div>
                <a href="{{ route('pharmacy.sales.show', $sale) }}" class="ui-btn-secondary">Back</a>
            </div>
            <div class="ui-card-body">
                @if($errors->any())
                    <div class="mb-4">
                        <x-ui.banner tone="danger" title="Please fix the following:">
                            <ul class="list-disc space-y-1 pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                        </x-ui.banner>
                    </div>
                @endif

                <form method="POST" action="{{ route('pharmacy.sales.return.store',$sale) }}" class="space-y-5">
                    @csrf
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label class="ui-label" for="return_date">Return Date <span class="text-danger">*</span></label>
                            <input type="date" name="return_date" id="return_date" value="{{ old('return_date', now()->toDateString()) }}" class="ui-input mt-1" required>
                        </div>
                        <div>
                            <label class="ui-label" for="refund_method">Refund Method</label>
                            <input name="refund_method" id="refund_method" value="{{ old('refund_method','cash') }}" class="ui-input mt-1">
                        </div>
                        <div class="sm:col-span-3">
                            <label class="ui-label" for="reason">Reason</label>
                            <textarea name="reason" id="reason" rows="2" class="ui-input mt-1">{{ old('reason') }}</textarea>
                        </div>
                    </div>

                    <div class="ui-table-wrap rounded-xl border border-ink-200">
                        <table class="ui-table">
                            <thead>
                                <tr>
                                    <th class="ui-th">Medicine</th>
                                    <th class="ui-th">Batch</th>
                                    <th class="ui-th text-right">Sold</th>
                                    <th class="ui-th text-right">Returned</th>
                                    <th class="ui-th text-right">Return Qty</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($sale->items as $i)
                                    @php $ret = (float)($returned[$i->id] ?? 0); $rem = (float)$i->quantity - $ret; @endphp
                                    <tr>
                                        <td class="ui-td font-medium text-ink-900">{{ $i->medicine?->name ?? '—' }}</td>
                                        <td class="ui-td tabular-nums text-ink-500">{{ $i->batch?->batch_no ?? '—' }}</td>
                                        <td class="ui-td-num">{{ number_format((float)$i->quantity,2) }}</td>
                                        <td class="ui-td-num text-ink-500">{{ number_format($ret,2) }}</td>
                                        <td class="ui-td">
                                            @if($rem > 0)
                                                <input type="hidden" name="items[{{ $loop->index }}][pharmacy_sale_item_id]" value="{{ $i->id }}">
                                                <div class="flex justify-end">
                                                    <input type="number" step="0.01" min="0" max="{{ $rem }}" name="items[{{ $loop->index }}][quantity]" class="ui-input w-28 text-right tabular-nums" placeholder="0">
                                                </div>
                                            @else
                                                <div class="text-right"><span class="ui-pill ui-pill-neutral">Fully returned</span></div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="flex items-center gap-3 border-t border-ink-200 pt-4">
                        <button class="ui-btn-danger">Process Return</button>
                        <a href="{{ route('pharmacy.sales.show', $sale) }}" class="ui-btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
