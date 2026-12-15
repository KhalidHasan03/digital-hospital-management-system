<x-app-layout>
    <x-slot name="header"><div class="flex justify-between items-center"><h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ ucfirst($labType) }} Tests</h2><a href="{{ route($labType.'.bills.index') }}" class="text-indigo-600">Bills</a></div></x-slot>
    <div class="py-6"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if(session('status'))<div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>@endif
        <div class="grid grid-cols-2 gap-4">
            <div class="bg-white p-4 shadow-sm rounded">
                <h3 class="font-semibold mb-2">Add Category</h3>
                <form method="POST" action="{{ route($labType.'.categories.store') }}" class="flex gap-2">@csrf<input name="name" class="border rounded p-2 w-full" placeholder="Category name" required><label class="flex items-center gap-1 text-sm"><input type="checkbox" name="is_active" value="1" checked>Active</label><button class="px-3 py-2 bg-indigo-600 text-white rounded">Save</button></form>
                <ul class="mt-3 text-sm list-disc ml-5">@foreach($categories as $c)<li>{{ $c->name }} {{ $c->is_active ? '' : '(inactive)' }}</li>@endforeach</ul>
            </div>
            <div class="bg-white p-4 shadow-sm rounded">
                <h3 class="font-semibold mb-2">Add Test</h3>
                <form method="POST" action="{{ route($labType.'.tests.store') }}" class="grid grid-cols-2 gap-2">@csrf
                    <select name="lab_test_category_id" class="border rounded p-2 col-span-2"><option value="">Category (optional)</option>@foreach($categories as $c)<option value="{{$c->id}}">{{$c->name}}</option>@endforeach</select>
                    <input name="name" class="border rounded p-2" placeholder="Test name" required>
                    <input name="code" class="border rounded p-2" placeholder="Code">
                    <input name="standard_charge" type="number" step="0.01" min="0" class="border rounded p-2" placeholder="Charge" required>
                    <input name="report_days" type="number" min="0" class="border rounded p-2" placeholder="Report days">
                    <label class="flex items-center gap-1 text-sm"><input type="checkbox" name="is_active" value="1" checked>Active</label>
                    <button class="px-3 py-2 bg-indigo-600 text-white rounded">Save</button>
                </form>
            </div>
        </div>
        <div class="bg-white p-4 shadow-sm rounded overflow-x-auto">
            <h3 class="font-semibold mb-2">Tests</h3>
            <table class="min-w-full text-sm"><thead><tr class="border-b text-left"><th class="p-2">Name</th><th class="p-2">Category</th><th class="p-2">Charge</th><th class="p-2">Params</th><th class="p-2">Add Param</th></tr></thead>
            <tbody>@foreach($tests as $t)<tr class="border-b align-top">
                <td class="p-2">{{ $t->name }}<div class="text-xs text-gray-500">{{ $t->code }}</div></td>
                <td class="p-2">{{ $t->category?->name ?? '-' }}</td>
                <td class="p-2">{{ number_format((float)$t->standard_charge,2) }}</td>
                <td class="p-2 text-xs">@foreach($t->parameters as $p)<div>{{ $p->name }} {{ $p->reference_range }} {{ $p->unit }}</div>@endforeach</td>
                <td class="p-2">@if($labType==='pathology')<form method="POST" action="{{ route($labType.'.tests.parameters.store',$t) }}" class="flex gap-1 flex-wrap">@csrf<input name="name" class="border rounded p-1 w-28" placeholder="Param" required><input name="reference_range" class="border rounded p-1 w-28" placeholder="Range"><input name="unit" class="border rounded p-1 w-20" placeholder="Unit"><button class="px-2 py-1 bg-gray-700 text-white rounded text-xs">Add</button></form>@else<span class="text-xs text-gray-500">N/A</span>@endif</td>
            </tr>@endforeach</tbody></table>
        </div>
    </div></div>
</x-app-layout>
