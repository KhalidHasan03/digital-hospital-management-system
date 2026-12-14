<x-app-layout>
    <x-slot name="header"><div class="flex justify-between items-center"><h2 class="font-semibold text-xl text-gray-800 leading-tight">IPD Admissions</h2>@can('ipd.add')<a href="{{ route('ipd.admissions.create') }}" class="px-4 py-2 bg-indigo-600 text-white rounded">New Admission</a>@endcan</div></x-slot>
    <div class="py-6"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if(session('status'))<div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>@endif
        <form method="GET" class="flex gap-2">
            <input name="q" value="{{ $search }}" placeholder="IPD no / patient" class="border rounded p-2">
            <select name="status" class="border rounded p-2"><option value="">All statuses</option>@foreach(['admitted','discharged','cancelled'] as $s)<option value="{{$s}}" @selected($status===$s)>{{$s}}</option>@endforeach</select>
            <button class="px-4 py-2 bg-gray-800 text-white rounded">Filter</button>
        </form>
        <div class="bg-white shadow-sm rounded overflow-x-auto">
            <table class="min-w-full text-sm"><thead><tr class="border-b text-left"><th class="p-3">IPD No</th><th class="p-3">Patient</th><th class="p-3">Doctor</th><th class="p-3">Bed</th><th class="p-3">Admitted</th><th class="p-3">Status</th><th class="p-3"></th></tr></thead>
            <tbody>@foreach($admissions as $a)
                <tr class="border-b"><td class="p-3">{{ $a->ipd_no }}</td><td class="p-3">{{ $a->patient?->name }} ({{ $a->patient?->patient_no }})</td><td class="p-3">{{ $a->doctor?->name }}</td><td class="p-3">{{ $a->currentBedAllotment?->bed?->name ?? '-' }}</td><td class="p-3">{{ optional($a->admission_at)->format('Y-m-d H:i') }}</td><td class="p-3">{{ $a->status }}</td><td class="p-3"><a class="text-indigo-600" href="{{ route('ipd.admissions.show',$a) }}">View</a></td></tr>
            @endforeach</tbody></table>
        </div>
        {{ $admissions->links() }}
    </div></div>
</x-app-layout>
