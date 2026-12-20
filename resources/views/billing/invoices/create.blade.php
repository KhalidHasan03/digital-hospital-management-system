<x-app-layout>
    <x-slot name="header">
        <div class="min-w-0">
            <p class="ui-kicker">Finance</p>
            <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">New Invoice</h1>
            <p class="mt-1 text-sm text-ink-500">Create an itemized invoice for a patient visit.</p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-5xl">
        <section class="ui-card">
            <div class="ui-card-header">
                <div>
                    <h2 class="text-base font-semibold text-ink-900">Invoice details</h2>
                    <p class="mt-1 text-sm text-ink-500">Fields marked with * are required.</p>
                </div>
            </div>
            <div class="ui-card-body">
                @if($errors->any())
                    <x-ui.banner tone="danger" class="mb-5">
                        <p class="font-semibold">Please correct the highlighted fields.</p>
                        <ul class="mt-1 list-disc pl-5">
                            @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                        </ul>
                    </x-ui.banner>
                @endif

                <form method="POST" action="{{ route('billing.invoices.store') }}" class="space-y-5">
                    @csrf
                    <div class="grid grid-cols-1 gap-x-5 gap-y-4 md:grid-cols-3">
                        <label class="ui-label">Patient*
                            <select name="patient_id" class="ui-input mt-1.5 h-11 text-sm" required>
                                <option value="">Select</option>
                                @foreach($patients as $p)<option value="{{$p->id}}" @selected(old('patient_id')==$p->id)>{{$p->patient_no}} - {{$p->name}}</option>@endforeach
                            </select>
                        </label>
                        <label class="ui-label">Visit Type
                            <select name="visit_type" class="ui-input mt-1.5 h-11 text-sm">@foreach(['opd','ipd','emergency','pathology','radiology','pharmacy'] as $t)<option value="{{$t}}" @selected(old('visit_type','opd')===$t)>{{strtoupper($t)}}</option>@endforeach</select>
                        </label>
                        <label class="ui-label">Invoice Date*
                            <input type="date" name="invoice_date" value="{{ old('invoice_date', now()->toDateString()) }}" class="ui-input mt-1.5 h-11 text-sm" required>
                        </label>
                        <label class="ui-label">Discount %
                            <input type="number" step="0.01" min="0" max="100" name="discount_percent" value="{{ old('discount_percent',0) }}" class="ui-input mt-1.5 h-11 text-sm tabular-nums">
                        </label>
                        <label class="ui-label">Tax %
                            <input type="number" step="0.01" min="0" max="100" name="tax_percent" value="{{ old('tax_percent',0) }}" class="ui-input mt-1.5 h-11 text-sm tabular-nums">
                        </label>
                    </div>

                    <div>
                        <h3 class="mb-2 text-sm font-semibold text-ink-900">Items</h3>
                        <div class="ui-table-wrap rounded-lg border border-ink-200">
                            <table class="ui-table" id="items-table">
                                <thead>
                                    <tr>
                                        <th scope="col" class="ui-th">Charge</th>
                                        <th scope="col" class="ui-th">Description</th>
                                        <th scope="col" class="ui-th text-right">Qty</th>
                                        <th scope="col" class="ui-th text-right">Unit Price</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-ink-100 bg-white">
                                    @for($i=0;$i<3;$i++)
                                        <tr>
                                            <td class="ui-td">
                                                <select name="items[{{$i}}][charge_id]" class="ui-input h-10 text-sm charge-select" data-index="{{$i}}"><option value="">-</option>@foreach($charges as $c)<option value="{{$c->id}}" data-name="{{$c->name}}" data-price="{{$c->standard_charge}}">{{$c->name}} ({{$c->standard_charge}})</option>@endforeach</select>
                                            </td>
                                            <td class="ui-td"><input name="items[{{$i}}][description]" id="desc-{{$i}}" class="ui-input h-10 text-sm" value="{{ old("items.$i.description") }}"></td>
                                            <td class="ui-td-num"><input name="items[{{$i}}][quantity]" type="number" step="0.01" min="0.01" value="{{ old("items.$i.quantity",1) }}" class="ui-input h-10 text-right text-sm tabular-nums"></td>
                                            <td class="ui-td-num"><input name="items[{{$i}}][unit_price]" id="price-{{$i}}" type="number" step="0.01" min="0" value="{{ old("items.$i.unit_price",0) }}" class="ui-input h-10 text-right text-sm tabular-nums"></td>
                                        </tr>
                                    @endfor
                                </tbody>
                            </table>
                        </div>
                        <p class="mt-2 text-xs text-ink-500">Leave unused rows blank (description required only for used rows).</p>
                    </div>

                    <label class="ui-label block">Notes
                        <textarea name="notes" class="ui-input mt-1.5 text-sm">{{ old('notes') }}</textarea>
                    </label>

                    <div class="flex flex-wrap items-center justify-end gap-3 border-t border-ink-200 pt-4">
                        <button class="ui-btn-primary">Create Invoice</button>
                    </div>
                </form>
            </div>
        </section>
    </div>

    <script>
        document.querySelectorAll('.charge-select').forEach(sel => {
            sel.addEventListener('change', e => {
                const opt = e.target.selectedOptions[0];
                const idx = e.target.dataset.index;
                if (opt && opt.dataset.name) {
                    const desc = document.getElementById('desc-' + idx);
                    const price = document.getElementById('price-' + idx);
                    if (desc && !desc.value) desc.value = opt.dataset.name;
                    if (price && (price.value === '0' || price.value === '0.00' || !price.value)) price.value = opt.dataset.price;
                }
            });
        });
    </script>
</x-app-layout>
