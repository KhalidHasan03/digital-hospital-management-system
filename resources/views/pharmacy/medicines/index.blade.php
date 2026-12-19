<x-app-layout>
    <x-slot name="header"><div class="flex justify-between items-center"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Medicines</h2><div class="flex gap-2">@can('pharmacy.add')<a href="{{ route('pharmacy.medicines.create') }}" class="px-4 py-2 bg-indigo-600 text-white rounded">Add Medicine</a>@endcan<a href="{{ route('pharmacy.purchases.index') }}" class="px-4 py-2 bg-gray-700 text-white rounded">Purchases</a><a href="{{ route('pharmacy.sales.index') }}" class="px-4 py-2 bg-gray-700 text-white rounded">Sales</a><a href="{{ route('pharmacy.alerts.index') }}" class="px-4 py-2 bg-amber-600 text-white rounded">Alerts</a></div></div></x-slot>
    <div class="py-6"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if(session('status'))<div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>@endif
        <form method="GET" class="ui-card flex flex-col gap-3 p-4 sm:flex-row sm:items-center"><div class="relative min-w-0 flex-1"><x-icons.search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" /><input name="q" value="{{ $search }}" placeholder="Medicine or generic name" class="ui-input h-10 pl-9 text-sm"></div><button class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-brand-700 px-4 text-sm font-semibold text-white hover:bg-brand-800"><x-icons.search class="h-4 w-4" />Search medicines</button>@if($search !== '')<a href="{{ route('pharmacy.medicines.index') }}" class="inline-flex h-10 items-center justify-center rounded-lg border border-ink-200 px-4 text-sm font-semibold text-ink-600 hover:bg-canvas">Reset</a>@endif</form>
        <div class="bg-white shadow-sm rounded overflow-x-auto">
            <table class="min-w-full text-sm"><thead><tr class="border-b text-left"><th class="p-3">Name</th><th class="p-3">Category</th><th class="p-3">Company</th><th class="p-3">Price</th><th class="p-3">Stock</th><th class="p-3">Reorder</th><th class="p-3">Active</th><th class="p-3"></th></tr></thead>
            <tbody>@foreach($medicines as $m)
                @php $stock = (float)($m->stock_on_hand ?? 0) - (float)($m->sold_on_hand ?? 0); $threshold = (int)($m->reorder_level ?: $m->min_stock_level); @endphp
                <tr class="border-b"><td class="p-3">{{ $m->name }}<div class="text-xs text-gray-500">{{ $m->generic_name }}</div></td><td class="p-3">{{ $m->category?->name ?? '-' }}</td><td class="p-3">{{ $m->company?->name ?? '-' }}</td><td class="p-3">{{ number_format((float)$m->selling_price,2) }}</td><td class="p-3 {{ $stock <= $threshold ? 'text-red-600 font-semibold' : '' }}">{{ number_format($stock,2) }}</td><td class="p-3">{{ $threshold }}</td><td class="p-3">{{ $m->is_active ? 'Yes' : 'No' }}</td><td class="p-3"><a class="text-indigo-600" href="{{ route('pharmacy.medicines.show',$m) }}">View</a></td></tr>
            @endforeach
            @if($medicines->isEmpty())<tr><td colspan="8" class="p-5"><x-ui.empty-state title="No medicines found" description="Try a different medicine or generic name." /></td></tr>@endif
            </tbody></table>
        </div>
        {{ $medicines->links() }}
    </div></div>
</x-app-layout>
