<x-app-layout>
    <x-slot name="header"><div class="flex justify-between items-center"><h2 class="font-semibold text-xl text-gray-800 leading-tight">OPD Visits</h2>@can('opd.add')<a href="{{ route('opd.visits.create') }}" class="px-4 py-2 bg-indigo-600 text-white rounded">New OPD Visit</a>@endcan</div></x-slot>
    <div class="py-6"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if(session('status'))<div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>@endif
        <form method="GET" class="ui-card flex flex-col gap-3 p-4 sm:flex-row sm:items-center"><div class="relative min-w-0 flex-1"><x-icons.search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" /><input name="q" value="{{ $search }}" placeholder="Search OPD number or patient" class="ui-input h-10 pl-9 text-sm"></div><button class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-brand-700 px-4 text-sm font-semibold text-white hover:bg-brand-800"><x-icons.search class="h-4 w-4" />Search visits</button>@if($search !== '')<a href="{{ route('opd.visits.index') }}" class="inline-flex h-10 items-center justify-center rounded-lg border border-ink-200 px-4 text-sm font-semibold text-ink-600 hover:bg-canvas">Reset</a>@endif</form>
        <div class="bg-white shadow-sm rounded overflow-x-auto">
            <table class="min-w-full text-sm"><thead><tr class="border-b text-left"><th class="p-3">OPD No</th><th class="p-3">Visit At</th><th class="p-3">Patient</th><th class="p-3">Doctor</th><th class="p-3">Status</th><th class="p-3"></th></tr></thead>
            <tbody>@foreach($visits as $v)<tr class="border-b"><td class="p-3">{{ $v->opd_no }}</td><td class="p-3">{{ optional($v->visit_at)->format('Y-m-d H:i') }}</td><td class="p-3">{{ $v->patient?->name }}</td><td class="p-3">{{ $v->doctor?->name }}</td><td class="p-3">{{ $v->status }}</td><td class="p-3"><a class="text-indigo-600" href="{{ route('opd.visits.show',$v) }}">View</a></td></tr>@endforeach
            @if($visits->isEmpty())<tr><td colspan="6" class="p-5"><x-ui.empty-state title="No OPD visits found" description="Try another OPD number or patient." /></td></tr>@endif</tbody></table>
        </div>
        {{ $visits->links() }}
    </div></div>
</x-app-layout>
