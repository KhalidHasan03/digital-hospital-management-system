<x-app-layout>
    <x-slot name="header"><div class="flex justify-between items-center"><h2 class="font-semibold text-xl text-gray-800 leading-tight">IPD Admissions</h2>@can('ipd.add')<a href="{{ route('ipd.admissions.create') }}" class="px-4 py-2 bg-indigo-600 text-white rounded">New Admission</a>@endcan</div></x-slot>
    <div class="py-6"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if(session('status'))<div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>@endif
        <form method="GET" class="ui-card grid grid-cols-1 gap-3 p-4 sm:grid-cols-[minmax(0,1fr)_12rem_auto_auto] sm:items-center">
            <div class="relative min-w-0"><x-icons.search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" /><input name="q" value="{{ $search }}" placeholder="Search IPD number or patient" class="ui-input h-10 pl-9 text-sm"></div>
            <div class="relative"><select name="status" class="ui-input ui-select-custom h-10 appearance-none pr-9 text-sm"><option value="">All statuses</option>@foreach(['admitted','discharged','cancelled'] as $s)<option value="{{$s}}" @selected($status===$s)>{{$s}}</option>@endforeach</select><x-icons.chevron-down class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" /></div>
            <button class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-brand-700 px-4 text-sm font-semibold text-white hover:bg-brand-800"><x-icons.search class="h-4 w-4" />Filter</button>
            @if($search !== '' || $status !== '')<a href="{{ route('ipd.admissions.index') }}" class="inline-flex h-10 items-center justify-center rounded-lg border border-ink-200 px-4 text-sm font-semibold text-ink-600 hover:bg-canvas">Reset filters</a>@endif
        </form>
        <div class="bg-white shadow-sm rounded overflow-x-auto">
            <table class="min-w-full text-sm"><thead><tr class="border-b text-left"><th class="p-3">IPD No</th><th class="p-3">Patient</th><th class="p-3">Doctor</th><th class="p-3">Bed</th><th class="p-3">Admitted</th><th class="p-3">Status</th><th class="p-3"></th></tr></thead>
            <tbody>@foreach($admissions as $a)
                <tr class="border-b"><td class="p-3">{{ $a->ipd_no }}</td><td class="p-3">{{ $a->patient?->name }} ({{ $a->patient?->patient_no }})</td><td class="p-3">{{ $a->doctor?->name }}</td><td class="p-3">{{ $a->currentBedAllotment?->bed?->name ?? '-' }}</td><td class="p-3">{{ optional($a->admission_at)->format('Y-m-d H:i') }}</td><td class="p-3">{{ $a->status }}</td><td class="p-3"><a class="text-indigo-600" href="{{ route('ipd.admissions.show',$a) }}">View</a></td></tr>
            @endforeach
            @if($admissions->isEmpty())<tr><td colspan="7" class="p-5"><x-ui.empty-state title="No admissions found" description="Try another IPD number, patient, or status." /></td></tr>@endif
            </tbody></table>
        </div>
        {{ $admissions->links() }}
    </div></div>
</x-app-layout>
