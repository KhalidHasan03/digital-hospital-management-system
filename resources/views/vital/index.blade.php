<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Birth & Death Records</h2></x-slot>
    <div class="py-6"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if(session('status'))<div class="bg-green-50 text-green-800 p-3 rounded">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="bg-red-50 text-red-800 p-3 rounded text-sm">{{ $errors->first() }}</div>@endif
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold mb-3">Manual Birth Record</h3>
                <form method="POST" action="{{ route('vital.births.store') }}" class="space-y-2">@csrf
                    <input name="child_name" placeholder="Child name" class="w-full rounded border-gray-300" required />
                    <div class="grid grid-cols-2 gap-2"><input name="gender" placeholder="Gender" class="rounded border-gray-300" /><input type="datetime-local" name="birth_at" value="{{ now() }}" class="rounded border-gray-300" required /></div>
                    <input name="place" placeholder="Place" class="w-full rounded border-gray-300" />
                    <select name="mother_patient_id" class="w-full rounded border-gray-300"><option value="">Mother patient (optional)</option>@foreach($mothers as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
                    <input name="father_name" placeholder="Father name" class="w-full rounded border-gray-300" />
                    <select name="doctor_id" class="w-full rounded border-gray-300"><option value="">Attending doctor (optional)</option>@foreach($doctors as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select>
                    <input type="number" step="0.01" name="weight_kg" placeholder="Weight (kg)" class="w-full rounded border-gray-300" />
                    <input name="note" placeholder="Note" class="w-full rounded border-gray-300" />
                    <button class="px-4 py-2 bg-indigo-600 text-white rounded">Save Birth</button>
                </form>
            </div>
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold mb-3">Death Record (marks patient deceased)</h3>
                <form method="POST" action="{{ route('vital.deaths.store') }}" class="space-y-2">@csrf
                    <select name="patient_id" class="w-full rounded border-gray-300" required><option value="">Select patient</option>@foreach($patients as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
                    <input type="datetime-local" name="death_at" value="{{ now() }}" class="w-full rounded border-gray-300" required />
                    <input name="place" placeholder="Place" class="w-full rounded border-gray-300" />
                    <input name="cause" placeholder="Cause" class="w-full rounded border-gray-300" />
                    <select name="doctor_id" class="w-full rounded border-gray-300"><option value="">Certifying doctor (optional)</option>@foreach($doctors as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select>
                    <input name="note" placeholder="Note" class="w-full rounded border-gray-300" />
                    <button class="px-4 py-2 bg-red-600 text-white rounded">Save Death</button>
                </form>
            </div>
        </div>
        <div class="bg-white shadow-sm sm:rounded-lg p-6">
            <h3 class="font-semibold mb-2">Birth Records</h3>
            <div class="overflow-x-auto"><table class="min-w-full text-sm"><thead class="bg-gray-50"><tr><th class="p-2 text-left">Cert</th><th class="p-2">Child</th><th class="p-2">Birth At</th><th class="p-2">Mother</th><th class="p-2">Doctor</th><th class="p-2">PDF</th></tr></thead>
            <tbody>@forelse($births as $r)<tr class="border-t"><td class="p-2">{{ $r->certificate_no }}</td><td class="p-2">{{ $r->child_name }}</td><td class="p-2">{{ optional($r->birth_at)->format('Y-m-d H:i') }}</td><td class="p-2">{{ $r->mother?->name ?? '-' }}</td><td class="p-2">{{ $r->doctor?->name ?? '-' }}</td><td class="p-2"><a class="text-indigo-600 underline" href="{{ route('vital.births.certificate', $r) }}">Certificate</a></td></tr>@empty<tr><td class="p-3" colspan="6">No birth records.</td></tr>@endforelse</tbody></table></div>
            {{ $births->links() }}
        </div>
        <div class="bg-white shadow-sm sm:rounded-lg p-6">
            <h3 class="font-semibold mb-2">Death Records</h3>
            <div class="overflow-x-auto"><table class="min-w-full text-sm"><thead class="bg-gray-50"><tr><th class="p-2 text-left">Cert</th><th class="p-2">Patient</th><th class="p-2">Death At</th><th class="p-2">Cause</th><th class="p-2">Doctor</th><th class="p-2">PDF</th></tr></thead>
            <tbody>@forelse($deaths as $r)<tr class="border-t"><td class="p-2">{{ $r->certificate_no }}</td><td class="p-2">{{ $r->patient?->name }}</td><td class="p-2">{{ optional($r->death_at)->format('Y-m-d H:i') }}</td><td class="p-2">{{ $r->cause }}</td><td class="p-2">{{ $r->doctor?->name ?? '-' }}</td><td class="p-2"><a class="text-indigo-600 underline" href="{{ route('vital.deaths.certificate', $r) }}">Certificate</a></td></tr>@empty<tr><td class="p-3" colspan="6">No death records.</td></tr>@endforelse</tbody></table></div>
            {{ $deaths->links() }}
        </div>
    </div></div>
</x-app-layout>
