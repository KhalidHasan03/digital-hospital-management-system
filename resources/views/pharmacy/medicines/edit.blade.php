<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="ui-kicker">Pharmacy</p>
            <h2 class="mt-1 text-xl font-semibold text-ink-900">Edit Medicine</h2>
            <p class="mt-1 text-sm text-ink-500">Update medicine details, pricing, and thresholds.</p>
        </div>
    </x-slot>

    <div class="max-w-4xl">
        <div class="ui-card">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Medicine details</p>
                    <h3 class="text-base font-semibold text-ink-900">{{ $medicine->name }}</h3>
                </div>
                <a href="{{ route('pharmacy.medicines.show', $medicine) }}" class="ui-btn-secondary">Back</a>
            </div>
            <div class="ui-card-body">
                @if($errors->any())
                    <div class="mb-4">
                        <x-ui.banner tone="danger" title="Please fix the following:">
                            <ul class="list-disc space-y-1 pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                        </x-ui.banner>
                    </div>
                @endif

                <form method="POST" action="{{ route('pharmacy.medicines.update',$medicine) }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @csrf @method('PUT')
                    <div class="sm:col-span-2">
                        <label class="ui-label" for="name">Name <span class="text-danger">*</span></label>
                        <input name="name" id="name" value="{{ old('name',$medicine->name) }}" class="ui-input mt-1" required>
                    </div>
                    <div>
                        <label class="ui-label" for="medicine_category_id">Category</label>
                        <select name="medicine_category_id" id="medicine_category_id" class="ui-input mt-1">
                            <option value="">—</option>
                            @foreach($categories as $c)<option value="{{$c->id}}" @selected(old('medicine_category_id',$medicine->medicine_category_id)==$c->id)>{{$c->name}}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="ui-label" for="medicine_company_id">Company</label>
                        <select name="medicine_company_id" id="medicine_company_id" class="ui-input mt-1">
                            <option value="">—</option>
                            @foreach($companies as $c)<option value="{{$c->id}}" @selected(old('medicine_company_id',$medicine->medicine_company_id)==$c->id)>{{$c->name}}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="ui-label" for="generic_name">Generic Name</label>
                        <input name="generic_name" id="generic_name" value="{{ old('generic_name',$medicine->generic_name) }}" class="ui-input mt-1">
                    </div>
                    <div>
                        <label class="ui-label" for="unit">Unit</label>
                        <input name="unit" id="unit" value="{{ old('unit',$medicine->unit) }}" class="ui-input mt-1">
                    </div>
                    <div>
                        <label class="ui-label" for="selling_price">Selling Price <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0" name="selling_price" id="selling_price" value="{{ old('selling_price',$medicine->selling_price) }}" class="ui-input mt-1" required>
                    </div>
                    <div>
                        <label class="ui-label" for="tax_percent">Tax %</label>
                        <input type="number" step="0.01" min="0" name="tax_percent" id="tax_percent" value="{{ old('tax_percent',$medicine->tax_percent) }}" class="ui-input mt-1">
                    </div>
                    <div>
                        <label class="ui-label" for="min_stock_level">Min Stock Level</label>
                        <input type="number" min="0" name="min_stock_level" id="min_stock_level" value="{{ old('min_stock_level',$medicine->min_stock_level) }}" class="ui-input mt-1">
                    </div>
                    <div>
                        <label class="ui-label" for="reorder_level">Reorder Level</label>
                        <input type="number" min="0" name="reorder_level" id="reorder_level" value="{{ old('reorder_level',$medicine->reorder_level) }}" class="ui-input mt-1">
                    </div>
                    <div class="flex items-end">
                        <label class="flex items-center gap-2 text-sm text-ink-700">
                            <input type="checkbox" name="is_active" value="1" class="rounded border-ink-300 text-brand-700 focus:ring-brand-500/25" @checked(old('is_active',$medicine->is_active))>
                            <span>Active</span>
                        </label>
                    </div>
                    <div class="sm:col-span-2 flex items-center gap-3 border-t border-ink-200 pt-4">
                        <button class="ui-btn-primary">Update Medicine</button>
                        <a href="{{ route('pharmacy.medicines.show', $medicine) }}" class="ui-btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
