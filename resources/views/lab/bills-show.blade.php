<x-app-layout>
    <x-slot name="header"><div class="flex justify-between items-center"><h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ ucfirst($labType) }} Bill {{ $labBill->bill_no }}</h2><div class="flex gap-3"><a href="{{ route($labType.'.bills.report.pdf',$labBill) }}" class="px-3 py-2 bg-gray-700 text-white rounded">Report PDF</a><a href="{{ route($labType.'.bills.index') }}" class="text-indigo-600 self-center">Back</a></div></div></x-slot>
    <div class="py-6"><div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if(session('status'))<div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="p-3 bg-red-100 text-red-800 rounded"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
        <div class="bg-white p-6 shadow-sm rounded grid grid-cols-2 gap-3 text-sm">
            <div><strong>Patient:</strong> {{ $labBill->patient?->name }} ({{ $labBill->patient?->patient_no }})</div><div><strong>Date:</strong> {{ optional($labBill->bill_date)->format('Y-m-d') }}</div>
            <div><strong>Doctor:</strong> {{ $labBill->doctor?->name ?? '-' }}</div><div><strong>Case:</strong> {{ $labBill->caseReference?->case_no ?? '-' }}</div>
            <div><strong>Prescription:</strong> {{ $labBill->prescription?->prescription_no ?? '-' }}</div><div><strong>TPA:</strong> {{ $labBill->tpa_enabled ? ($labBill->tpaOrganization?->name ?? 'Yes') : 'No' }}</div>
            <div><strong>Invoice:</strong> @if($labBill->invoice)<a class="text-indigo-600" href="{{ route('billing.invoices.show',$labBill->invoice) }}">{{ $labBill->invoice->invoice_no }}</a>@else - @endif</div><div><strong>Status:</strong> {{ $labBill->status }}</div>
            <div><strong>Subtotal:</strong> {{ number_format((float)$labBill->subtotal,2) }}</div><div><strong>Discount:</strong> {{ number_format((float)$labBill->discount_amount,2) }} ({{ number_format((float)$labBill->discount_percent,2) }}%)</div>
            <div><strong>Net:</strong> {{ number_format((float)$labBill->net_amount,2) }}</div><div><strong>Notes:</strong> {{ $labBill->notes }}</div>
        </div>

        <form method="POST" action="{{ route($labType.'.bills.results.store',$labBill) }}" class="space-y-4">@csrf
            @foreach($labBill->items as $item)
            <div class="bg-white p-6 shadow-sm rounded">
                <div class="flex justify-between items-center mb-3">
                    <h3 class="font-semibold">{{ $item->test_name }}</h3>
                    <select name="items[{{ $item->id }}][report_status]" class="border rounded p-2">
                        @foreach(['pending','collected','reported'] as $s)<option value="{{$s}}" @selected($item->report_status===$s)>{{ ucfirst($s) }}</option>@endforeach
                    </select>
                </div>
                @if($item->results->count())
                <table class="min-w-full text-sm mb-3"><thead><tr class="border-b"><th class="p-2 text-left">Parameter</th><th class="p-2">Reference</th><th class="p-2">Unit</th><th class="p-2">Result</th><th class="p-2">Remark</th></tr></thead>
                <tbody>@foreach($item->results as $r)<tr class="border-b">
                    <td class="p-2">{{ $r->parameter_name }}</td><td class="p-2">{{ $r->reference_range }}</td><td class="p-2">{{ $r->unit }}</td>
                    <td class="p-2"><input name="items[{{ $item->id }}][results][{{ $r->id }}][result_value]" value="{{ old("items.$item->id.results.$r->id.result_value",$r->result_value) }}" class="border rounded p-2 w-full"></td>
                    <td class="p-2"><input name="items[{{ $item->id }}][results][{{ $r->id }}][remark]" value="{{ old("items.$item->id.results.$r->id.remark",$r->remark) }}" class="border rounded p-2 w-full"></td>
                </tr>@endforeach</tbody></table>
                @endif
                <label class="block text-sm">Result Notes<textarea name="items[{{ $item->id }}][result_notes]" class="border rounded w-full p-2">{{ old("items.$item->id.result_notes",$item->result_notes) }}</textarea></label>
            </div>
            @endforeach
            @can($labType.'.edit')
            <button class="px-4 py-2 bg-indigo-600 text-white rounded">Save Results</button>
            @endcan
        </form>
    </div></div>
</x-app-layout>
