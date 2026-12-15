<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Edit Medicine</h2></x-slot>
    <div class="py-6"><div class="max-w-3xl mx-auto sm:px-6 lg:px-8"><div class="bg-white p-6 shadow-sm rounded">
        @if($errors->any())<div class="mb-4 p-3 bg-red-100 text-red-800 rounded"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
        <form method="POST" action="{{ route('pharmacy.medicines.update',$medicine) }}" class="grid grid-cols-2 gap-4">@csrf @method('PUT')
            <label class="col-span-2">Name*<input name="name" value="{{ old('name',$medicine->name) }}" class="border rounded w-full p-2" required></label>
            <label>Category<select name="medicine_category_id" class="border rounded w-full p-2"><option value="">-</option>@foreach($categories as $c)<option value="{{$c->id}}" @selected(old('medicine_category_id',$medicine->medicine_category_id)==$c->id)>{{$c->name}}</option>@endforeach</select></label>
            <label>Company<select name="medicine_company_id" class="border rounded w-full p-2"><option value="">-</option>@foreach($companies as $c)<option value="{{$c->id}}" @selected(old('medicine_company_id',$medicine->medicine_company_id)==$c->id)>{{$c->name}}</option>@endforeach</select></label>
            <label>Generic Name<input name="generic_name" value="{{ old('generic_name',$medicine->generic_name) }}" class="border rounded w-full p-2"></label>
            <label>Unit<input name="unit" value="{{ old('unit',$medicine->unit) }}" class="border rounded w-full p-2"></label>
            <label>Selling Price*<input type="number" step="0.01" min="0" name="selling_price" value="{{ old('selling_price',$medicine->selling_price) }}" class="border rounded w-full p-2" required></label>
            <label>Tax %<input type="number" step="0.01" min="0" name="tax_percent" value="{{ old('tax_percent',$medicine->tax_percent) }}" class="border rounded w-full p-2"></label>
            <label>Min Stock Level<input type="number" min="0" name="min_stock_level" value="{{ old('min_stock_level',$medicine->min_stock_level) }}" class="border rounded w-full p-2"></label>
            <label>Reorder Level<input type="number" min="0" name="reorder_level" value="{{ old('reorder_level',$medicine->reorder_level) }}" class="border rounded w-full p-2"></label>
            <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" @checked(old('is_active',$medicine->is_active))> Active</label>
            <div class="col-span-2"><button class="px-4 py-2 bg-indigo-600 text-white rounded">Update</button></div>
        </form>
    </div></div></div>
</x-app-layout>
