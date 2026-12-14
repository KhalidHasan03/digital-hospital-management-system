<x-app-layout>
    <x-slot name="header"><div class="flex justify-between items-center"><h2 class="font-semibold text-xl text-gray-800 leading-tight">OPD Visit {{ $visit->opd_no }}</h2><a href="{{ route('opd.visits.index') }}" class="text-indigo-600">Back</a></div></x-slot>
    <div class="py-6"><div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if(session('status'))<div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="p-3 bg-red-100 text-red-800 rounded"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
        <div class="bg-white p-6 shadow-sm rounded grid grid-cols-2 gap-3 text-sm">
            <div><strong>OPD No:</strong> {{ $visit->opd_no }}</div><div><strong>Status:</strong> {{ $visit->status }}</div>
            <div><strong>Patient:</strong> {{ $visit->patient?->name }} ({{ $visit->patient?->patient_no }})</div><div><strong>Doctor:</strong> {{ $visit->doctor?->name }}</div>
            <div><strong>Visit At:</strong> {{ optional($visit->visit_at)->format('Y-m-d H:i') }}</div><div><strong>Fee:</strong> {{ number_format((float)$visit->consultation_fee,2) }}</div>
            <div><strong>Appointment:</strong> {{ $visit->appointment?->appointment_no ?? '-' }}</div><div><strong>Invoice:</strong> {{ $visit->invoice?->invoice_no ?? '-' }}</div>
            <div><strong>Case:</strong> {{ $visit->caseReference?->case_no ?? '-' }}</div><div></div>
            <div class="col-span-2"><strong>Symptoms:</strong> {{ $visit->symptoms }}</div>
            <div class="col-span-2"><strong>Notes:</strong> {{ $visit->notes }}</div>
        </div>

        <div class="bg-white p-6 shadow-sm rounded">
            <h3 class="font-semibold mb-3">Add Checkup (Vitals)</h3>
            @can('opd.add')
            <form method="POST" action="{{ route('opd.visits.checkups.store',$visit) }}" class="grid grid-cols-3 gap-3">@csrf
                <label>Height (cm)<input name="height_cm" type="number" step="0.01" class="border rounded w-full p-2"></label>
                <label>Weight (kg)<input name="weight_kg" type="number" step="0.01" class="border rounded w-full p-2"></label>
                <label>BP<input name="bp" class="border rounded w-full p-2" placeholder="120/80"></label>
                <label>Pulse<input name="pulse" class="border rounded w-full p-2"></label>
                <label>Temperature<input name="temperature" type="number" step="0.01" class="border rounded w-full p-2"></label>
                <label>Next Visit<input type="date" name="next_visit_date" class="border rounded w-full p-2"></label>
                <label class="col-span-3">Symptoms<textarea name="symptoms" class="border rounded w-full p-2"></textarea></label>
                <label class="col-span-3">Findings<textarea name="findings" class="border rounded w-full p-2"></textarea></label>
                <label class="col-span-3">Advice<textarea name="advice" class="border rounded w-full p-2"></textarea></label>
                <div class="col-span-3"><button class="px-4 py-2 bg-indigo-600 text-white rounded">Save Checkup</button></div>
            </form>
            @endcan
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full text-sm"><thead><tr class="border-b text-left"><th class="p-2">Checkup</th><th class="p-2">Vitals</th><th class="p-2">Findings</th><th class="p-2">Advice</th></tr></thead>
                <tbody>@foreach($visit->checkups as $c)<tr class="border-b"><td class="p-2">{{ $c->checkup_no }}</td><td class="p-2">H:{{ $c->height_cm }} W:{{ $c->weight_kg }} BP:{{ $c->bp }} P:{{ $c->pulse }} T:{{ $c->temperature }}</td><td class="p-2">{{ $c->findings }}</td><td class="p-2">{{ $c->advice }}</td></tr>@endforeach</tbody></table>
            </div>
        </div>

        <div class="bg-white p-6 shadow-sm rounded">
            <h3 class="font-semibold mb-3">Prescription</h3>
            @can('opd.add')
            <form method="POST" action="{{ route('opd.visits.prescriptions.store',$visit) }}" class="space-y-3">@csrf
                <div class="grid grid-cols-2 gap-3">
                    <label>Date<input type="date" name="prescription_date" value="{{ now()->toDateString() }}" class="border rounded w-full p-2"></label>
                    <label>Notes<input name="notes" class="border rounded w-full p-2"></label>
                </div>
                <table class="min-w-full text-sm"><thead><tr class="border-b"><th class="p-2">Medicine</th><th class="p-2">Dose</th><th class="p-2">Frequency</th><th class="p-2">Duration</th><th class="p-2">Instruction</th></tr></thead>
                <tbody>
                    @for($i=0;$i<4;$i++)
                    <tr class="border-b">
                        <td class="p-1"><input name="items[{{$i}}][medicine_name]" class="border rounded p-2 w-full" placeholder="Medicine name"></td>
                        <td class="p-1"><input name="items[{{$i}}][dose]" class="border rounded p-2 w-full"></td>
                        <td class="p-1"><input name="items[{{$i}}][frequency]" class="border rounded p-2 w-full"></td>
                        <td class="p-1"><input name="items[{{$i}}][duration]" class="border rounded p-2 w-full"></td>
                        <td class="p-1"><input name="items[{{$i}}][instruction]" class="border rounded p-2 w-full"></td>
                    </tr>
                    @endfor
                </tbody></table>
                <button class="px-4 py-2 bg-indigo-600 text-white rounded">Save Prescription</button>
            </form>
            @endcan
            <div class="mt-4 space-y-3">
                @foreach($visit->prescriptions as $rx)
                    <div class="border rounded p-3">
                        <div class="flex justify-between items-center"><div><strong>{{ $rx->prescription_no }}</strong> ({{ optional($rx->prescription_date)->format('Y-m-d') }}) - {{ $rx->doctor?->name }}</div>
                        <div class="space-x-2 text-sm">
                            <a class="text-indigo-600" href="{{ route('opd.visits.prescriptions.print', [$visit, $rx]) }}">Print</a>
                            <a class="text-indigo-600" href="{{ route('opd.visits.prescriptions.pdf', [$visit, $rx]) }}">PDF</a>
                        </div></div>
                        <table class="min-w-full text-sm mt-2"><thead><tr class="border-b"><th class="p-1 text-left">Medicine</th><th class="p-1">Dose</th><th class="p-1">Freq</th><th class="p-1">Duration</th><th class="p-1">Instruction</th></tr></thead>
                        <tbody>@foreach($rx->items as $item)<tr class="border-b"><td class="p-1">{{ $item->medicine_name }}</td><td class="p-1">{{ $item->dose }}</td><td class="p-1">{{ $item->frequency }}</td><td class="p-1">{{ $item->duration }}</td><td class="p-1">{{ $item->instruction }}</td></tr>@endforeach</tbody></table>
                    </div>
                @endforeach
            </div>
        </div>
    </div></div>
</x-app-layout>
