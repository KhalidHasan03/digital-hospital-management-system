<x-app-layout>
    <x-slot name="header"><div class="flex justify-between items-center"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Admission {{ $admission->ipd_no }}</h2><a href="{{ route('ipd.admissions.index') }}" class="text-indigo-600">Back</a></div></x-slot>
    <div class="py-6"><div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if(session('status'))<div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="p-3 bg-red-100 text-red-800 rounded"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
        <div class="bg-white p-6 shadow-sm rounded grid grid-cols-2 gap-3 text-sm">
            <div><strong>IPD No:</strong> {{ $admission->ipd_no }}</div><div><strong>Status:</strong> {{ $admission->status }}</div>
            <div><strong>Patient:</strong> {{ $admission->patient?->name }} ({{ $admission->patient?->patient_no }})</div><div><strong>Doctor:</strong> {{ $admission->doctor?->name }}</div>
            <div><strong>Case:</strong> {{ $admission->caseReference?->case_no ?? '-' }}</div><div><strong>Admission Type:</strong> {{ $admission->admission_type ?? '-' }}</div>
            <div><strong>Admitted At:</strong> {{ optional($admission->admission_at)->format('Y-m-d H:i') }}</div><div><strong>Discharged At:</strong> {{ optional($admission->discharge_at)->format('Y-m-d H:i') ?? '-' }}</div>
            <div class="col-span-2"><strong>Current Bed:</strong> {{ $admission->currentBedAllotment?->bed?->name ?? '-' }}</div>
            <div class="col-span-2"><strong>Reason:</strong> {{ $admission->admission_reason }}</div>
            <div class="col-span-2"><strong>Diagnosis:</strong> {{ $admission->diagnosis }}</div>
            <div class="col-span-2"><strong>Discharge Summary:</strong> {{ $admission->discharge_summary }}</div>
            <div class="col-span-2"><strong>Notes:</strong> {{ $admission->notes }}</div>
        </div>

        @if($admission->status === 'admitted')
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @can('ipd.edit')
            <div class="bg-white p-6 shadow-sm rounded">
                <h3 class="font-semibold mb-3">Transfer Bed</h3>
                <form method="POST" action="{{ route('ipd.admissions.transfer', $admission) }}" class="space-y-3">@csrf
                    <label class="block">New Bed<select name="bed_id" class="border rounded w-full p-2" required><option value="">Select available bed</option>@foreach($beds as $b)<option value="{{$b->id}}">{{$b->name}}</option>@endforeach</select></label>
                    <label class="block">Transfer At<input type="datetime-local" name="transfer_at" value="{{ now()->format('Y-m-d\TH:i') }}" class="border rounded w-full p-2"></label>
                    <label class="block">Notes<input name="notes" class="border rounded w-full p-2"></label>
                    <button class="px-4 py-2 bg-amber-600 text-white rounded">Transfer</button>
                </form>
            </div>
            <div class="bg-white p-6 shadow-sm rounded">
                <h3 class="font-semibold mb-3">Discharge</h3>
                <form method="POST" action="{{ route('ipd.admissions.discharge', $admission) }}" class="space-y-3">@csrf
                    <label class="block">Discharge At<input type="datetime-local" name="discharge_at" value="{{ now()->format('Y-m-d\TH:i') }}" class="border rounded w-full p-2"></label>
                    <label class="block">Discharge Summary<textarea name="discharge_summary" class="border rounded w-full p-2">{{ old('discharge_summary') }}</textarea></label>
                    <label class="block">Notes<textarea name="notes" class="border rounded w-full p-2">{{ old('notes') }}</textarea></label>
                    <label class="block"><input type="checkbox" name="mark_deceased" value="1" class="mr-1" /> Mark deceased (creates death record)</label>
                    <button class="px-4 py-2 bg-red-600 text-white rounded" onclick="return confirm('Discharge this patient?')">Discharge</button>
                </form>
            </div>
            @endcan
        </div>
        @endif

        <div class="bg-white p-6 shadow-sm rounded">
            <h3 class="font-semibold mb-3">Bed Allotment History</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm"><thead><tr class="border-b text-left"><th class="p-2">Bed</th><th class="p-2">From</th><th class="p-2">To</th><th class="p-2">Active</th><th class="p-2">Notes</th></tr></thead>
                <tbody>@foreach($admission->bedAllotments()->with('bed')->orderByDesc('allotted_from')->get() as $ba)
                    <tr class="border-b"><td class="p-2">{{ $ba->bed?->name }}</td><td class="p-2">{{ optional($ba->allotted_from)->format('Y-m-d H:i') }}</td><td class="p-2">{{ optional($ba->allotted_to)->format('Y-m-d H:i') ?? '-' }}</td><td class="p-2">{{ $ba->is_active ? 'Yes' : 'No' }}</td><td class="p-2">{{ $ba->notes }}</td></tr>
                @endforeach</tbody></table>
            </div>
        </div>
    </div></div>
</x-app-layout>
