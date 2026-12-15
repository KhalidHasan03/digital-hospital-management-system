<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Return Sale {{ $sale->sale_no }}</h2></x-slot>
    <div class="py-6"><div class="max-w-5xl mx-auto sm:px-6 lg:px-8"><div class="bg-white p-6 shadow-sm rounded">
        @if($errors->any())<div class="mb-4 p-3 bg-red-100 text-red-800 rounded"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
        <form method="POST" action="{{ route('pharmacy.sales.return.store',$sale) }}" class="space-y-4">@csrf
            <div class="grid grid-cols-3 gap-4">
                <label>Return Date*<input type="date" name="return_date" value="{{ old('return_date', now()->toDateString()) }}" class="border rounded w-full p-2" required></label>
                <label>Refund Method<input name="refund_method" value="{{ old('refund_method','cash') }}" class="border rounded w-full p-2"></label>
                <label class="col-span-3">Reason<textarea name="reason" class="border rounded w-full p-2">{{ old('reason') }}</textarea></label>
            </div>
            <table class="min-w-full text-sm"><thead><tr class="border-b"><th class="p-2 text-left">Medicine</th><th class="p-2">Batch</th><th class="p-2">Sold</th><th class="p-2">Returned</th><th class="p-2">Return Qty</th></tr></thead>
            <tbody>@foreach($sale->items as $i)
                @php $ret = (float)($returned[$i->id] ?? 0); $rem = (float)$i->quantity - $ret; @endphp
                <tr class="border-b">
                    <td class="p-2">{{ $i->medicine?->name }}</td><td class="p-2">{{ $i->batch?->batch_no }}</td><td class="p-2">{{ number_format((float)$i->quantity,2) }}</td><td class="p-2">{{ number_format($ret,2) }}</td>
                    <td class="p-2">@if($rem > 0)<input type="hidden" name="items[{{ $loop->index }}][pharmacy_sale_item_id]" value="{{ $i->id }}"><input type="number" step="0.01" min="0" max="{{ $rem }}" name="items[{{ $loop->index }}][quantity]" class="border rounded p-2 w-28">@else <span class="text-gray-500">Fully returned</span>@endif</td>
                </tr>
            @endforeach</tbody></table>
            <button class="px-4 py-2 bg-red-600 text-white rounded">Process Return</button>
        </form>
    </div></div></div>
</x-app-layout>
