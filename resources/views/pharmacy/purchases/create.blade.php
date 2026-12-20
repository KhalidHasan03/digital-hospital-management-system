<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="ui-kicker">Pharmacy</p>
            <h2 class="mt-1 text-xl font-semibold text-ink-900">New Medicine Purchase</h2>
            <p class="mt-1 text-sm text-ink-500">Record a supplier purchase and add batches to stock.</p>
        </div>
    </x-slot>

    <div class="space-y-4">
        <div class="ui-card">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Purchase entry</p>
                    <h3 class="text-base font-semibold text-ink-900">Supplier &amp; items</h3>
                </div>
                <a href="{{ route('pharmacy.purchases.index') }}" class="ui-btn-secondary">Back</a>
            </div>
            <div class="ui-card-body">
                @if($errors->any())
                    <div class="mb-4">
                        <x-ui.banner tone="danger" title="Please fix the following:">
                            <ul class="list-disc space-y-1 pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                        </x-ui.banner>
                    </div>
                @endif

                <form method="POST" action="{{ route('pharmacy.purchases.store') }}" class="space-y-5">
                    @csrf
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label class="ui-label" for="supplier_id">Supplier <span class="text-danger">*</span></label>
                            <select name="supplier_id" id="supplier_id" class="ui-input mt-1" required>
                                <option value="">Select supplier</option>
                                @foreach($suppliers as $s)<option value="{{$s->id}}" @selected(old('supplier_id')==$s->id)>{{$s->name}}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label class="ui-label" for="purchase_date">Purchase Date <span class="text-danger">*</span></label>
                            <input type="date" name="purchase_date" id="purchase_date" value="{{ old('purchase_date', now()->toDateString()) }}" class="ui-input mt-1" required>
                        </div>
                        <div>
                            <label class="ui-label" for="reference_no">Reference</label>
                            <input name="reference_no" id="reference_no" value="{{ old('reference_no') }}" class="ui-input mt-1">
                        </div>
                    </div>

                    <div class="ui-table-wrap rounded-xl border border-ink-200">
                        <table class="ui-table">
                            <thead>
                                <tr>
                                    <th class="ui-th">Medicine</th>
                                    <th class="ui-th">Batch</th>
                                    <th class="ui-th">Expiry</th>
                                    <th class="ui-th text-right">Qty</th>
                                    <th class="ui-th text-right">Purchase</th>
                                    <th class="ui-th text-right">Sale</th>
                                    <th class="ui-th text-right">Tax%</th>
                                </tr>
                            </thead>
                            <tbody>
                                @for($i=0;$i<5;$i++)
                                <tr>
                                    <td class="ui-td min-w-[220px]">
                                        <select name="items[{{$i}}][medicine_id]" class="ui-input w-full">
                                            <option value="">—</option>
                                            @foreach($medicines as $m)<option value="{{$m->id}}" @selected(old("items.$i.medicine_id")==$m->id)>{{$m->name}}</option>@endforeach
                                        </select>
                                    </td>
                                    <td class="ui-td"><input name="items[{{$i}}][batch_no]" value="{{ old("items.$i.batch_no") }}" class="ui-input w-28"></td>
                                    <td class="ui-td"><input type="date" name="items[{{$i}}][expiry_date]" value="{{ old("items.$i.expiry_date") }}" class="ui-input w-36"></td>
                                    <td class="ui-td"><input type="number" step="0.01" min="0" name="items[{{$i}}][quantity]" value="{{ old("items.$i.quantity") }}" class="ui-input w-24 text-right tabular-nums"></td>
                                    <td class="ui-td"><input type="number" step="0.01" min="0" name="items[{{$i}}][purchase_price]" value="{{ old("items.$i.purchase_price") }}" class="ui-input w-28 text-right tabular-nums"></td>
                                    <td class="ui-td"><input type="number" step="0.01" min="0" name="items[{{$i}}][sale_price]" value="{{ old("items.$i.sale_price") }}" class="ui-input w-28 text-right tabular-nums"></td>
                                    <td class="ui-td"><input type="number" step="0.01" min="0" name="items[{{$i}}][tax_percent]" value="{{ old("items.$i.tax_percent",0) }}" class="ui-input w-20 text-right tabular-nums"></td>
                                </tr>
                                @endfor
                            </tbody>
                        </table>
                    </div>

                    <div>
                        <label class="ui-label" for="notes">Notes</label>
                        <textarea name="notes" id="notes" rows="2" class="ui-input mt-1">{{ old('notes') }}</textarea>
                    </div>
                    <div class="flex items-center gap-3 border-t border-ink-200 pt-4">
                        <button class="ui-btn-primary">Save Purchase</button>
                        <a href="{{ route('pharmacy.purchases.index') }}" class="ui-btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
