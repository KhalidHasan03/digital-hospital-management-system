<x-app-layout>
    <x-slot name="header"><div class="flex justify-between items-center"><h2 class="font-semibold text-xl text-gray-800 leading-tight">OPD Visits</h2>@can('opd.add')<a href="{{ route('opd.visits.create') }}" class="px-4 py-2 bg-indigo-600 text-white rounded">New OPD Visit</a>@endcan</div></x-slot>
    <div class="py-6"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if(session('status'))<div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>@endif
        <form method="GET" class="flex gap-2"><input name="q" value="{{ $search }}" placeholder="Search OPD no / patient" class="border rounded p-2 w-full"><button class="px-4 py-2 bg-gray-800 text-white rounded">Search</button></form>
        <div class="bg-white shadow-sm rounded overflow-x-auto">
            <table class="min-w-full text-sm"><thead><tr class="border-b text-left"><th class="p-3">OPD No</th><th class="p-3">Visit At</th><th class="p-3">Patient</th><th class="p-3">Doctor</th><th class="p-3">Status</th><th class="p-3"></th></tr></thead>
            <tbody>@foreach($visits as $v)<tr class="border-b"><td class="p-3">{{ $v->opd_no }}</td><td class="p-3">{{ optional($v->visit_at)->format('Y-m-d H:i') }}</td><td class="p-3">{{ $v->patient?->name }}</td><td class="p-3">{{ $v->doctor?->name }}</td><td class="p-3">{{ $v->status }}</td><td class="p-3"><a class="text-indigo-600" href="{{ route('opd.visits.show',$v) }}">View</a></td></tr>@endforeach</tbody></table>
        </div>
        {{ $visits->links() }}
    </div></div>
</x-app-layout>
