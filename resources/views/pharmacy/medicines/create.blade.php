<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="ui-kicker">Pharmacy</p>
            <h2 class="mt-1 text-xl font-semibold text-ink-900">Add Medicine</h2>
            <p class="mt-1 text-sm text-ink-500">Create a medicine record with pricing and stock thresholds.</p>
        </div>
    </x-slot>

    <div class="max-w-4xl">
        <div class="ui-card">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Medicine details</p>
                    <h3 class="text-base font-semibold text-ink-900">New medicine</h3>
                </div>
                <a href="{{ route('pharmacy.medicines.index') }}" class="ui-btn-secondary">Back</a>
            </div>
            <div class="ui-card-body">
                @if($errors->any())
                    <div class="mb-4">
                        <x-ui.banner tone="danger" title="Please fix the following:">
                            <ul class="list-disc space-y-1 pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                        </x-ui.banner>
                    </div>
                @endif

                <form method="POST" action="{{ route('pharmacy.medicines.store') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @csrf
                    <div class="sm:col-span-2">
                        <label class="ui-label" for="name">Name <span class="text-danger">*</span></label>
                        <input name="name" id="name" value="{{ old('name') }}" class="ui-input mt-1" required>
                    </div>
                    <div>
                        <label class="ui-label" for="medicine_category_id">Category</label>
                        <select name="medicine_category_id" id="medicine_category_id" class="ui-input mt-1">
                            <option value="">—</option>
                            @foreach($categories as $c)<option value="{{$c->id}}" @selected(old('medicine_category_id')==$c->id)>{{$c->name}}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="ui-label" for="medicine_company_id">Company</label>
                        <select name="medicine_company_id" id="medicine_company_id" class="ui-input mt-1">
                            <option value="">—</option>
                            @foreach($companies as $c)<option value="{{$c->id}}" @selected(old('medicine_company_id')==$c->id)>{{$c->name}}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="ui-label" for="generic_name">Generic Name</label>
                        <input name="generic_name" id="generic_name" value="{{ old('generic_name') }}" class="ui-input mt-1">
                    </div>
                    <div>
                        <label class="ui-label" for="unit">Unit</label>
                        <input name="unit" id="unit" value="{{ old('unit') }}" class="ui-input mt-1" placeholder="tab / bottle">
                    </div>
                    <div>
                        <label class="ui-label" for="selling_price">Selling Price <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0" name="selling_price" id="selling_price" value="{{ old('selling_price',0) }}" class="ui-input mt-1" required>
                    </div>
                    <div>
                        <label class="ui-label" for="tax_percent">Tax %</label>
                        <input type="number" step="0.01" min="0" name="tax_percent" id="tax_percent" value="{{ old('tax_percent',0) }}" class="ui-input mt-1">
                    </div>
                    <div>
                        <label class="ui-label" for="min_stock_level">Min Stock Level</label>
                        <input type="number" min="0" name="min_stock_level" id="min_stock_level" value="{{ old('min_stock_level',0) }}" class="ui-input mt-1">
                    </div>
                    <div>
                        <label class="ui-label" for="reorder_level">Reorder Level</label>
                        <input type="number" min="0" name="reorder_level" id="reorder_level" value="{{ old('reorder_level',0) }}" class="ui-input mt-1">
                    </div>
                    <div class="flex items-end">
                        <label class="flex items-center gap-2 text-sm text-ink-700">
                            <input type="checkbox" name="is_active" value="1" class="rounded border-ink-300 text-brand-700 focus:ring-brand-500/25" checked>
                            <span>Active</span>
                        </label>
                    </div>
                    <div class="sm:col-span-2 flex items-center gap-3 border-t border-ink-200 pt-4">
                        <button class="ui-btn-primary">Save Medicine</button>
                        <a href="{{ route('pharmacy.medicines.index') }}" class="ui-btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
