<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">IPD Census</h2></x-slot>
    <div class="py-6"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
        <div class="bg-white shadow-sm sm:rounded-lg p-6">
            <form method="GET" class="flex flex-wrap gap-3 items-end mb-4 text-sm">
                <label>From <input type="date" name="from" value="{{ $from }}" class="rounded border-gray-300"></label>
                <label>To <input type="date" name="to" value="{{ $to }}" class="rounded border-gray-300"></label>
                <x-primary-button>Filter</x-primary-button>
                <a class="underline text-indigo-600" href="{{ request()->fullUrlWithQuery(['export'=>'csv']) }}">CSV/Excel</a>
                <a class="underline text-indigo-600" href="{{ request()->fullUrlWithQuery(['export'=>'pdf']) }}">PDF</a>
                <a class="underline text-gray-600" href="{{ route('reports.index') }}">Back</a>
            </form>
            <h3 class="font-semibold mb-2">Admitted in Range ({{ $admitted->count() }})</h3>
            <table class="min-w-full text-sm mb-6">
                <thead><tr class="border-b"><th class="text-left py-2">IPD No</th><th class="text-left">Patient</th><th class="text-left">Doctor</th><th class="text-left">Admission</th><th class="text-left">Status</th></tr></thead>
                <tbody>@foreach($admitted as $r)<tr class="border-b"><td class="py-2">{{ $r->ipd_no }}</td><td>{{ $r->patient?->name }}</td><td>{{ $r->doctor?->name }}</td><td>{{ optional($r->admission_at)->format('Y-m-d H:i') }}</td><td>{{ $r->status }}</td></tr>@endforeach</tbody>
            </table>
            <h3 class="font-semibold mb-2">Discharged in Range ({{ $discharged->count() }})</h3>
            <table class="min-w-full text-sm">
                <thead><tr class="border-b"><th class="text-left py-2">IPD No</th><th class="text-left">Patient</th><th class="text-left">Doctor</th><th class="text-left">Admission</th><th class="text-left">Discharge</th></tr></thead>
                <tbody>@foreach($discharged as $r)<tr class="border-b"><td class="py-2">{{ $r->ipd_no }}</td><td>{{ $r->patient?->name }}</td><td>{{ $r->doctor?->name }}</td><td>{{ optional($r->admission_at)->format('Y-m-d H:i') }}</td><td>{{ optional($r->discharge_at)->format('Y-m-d H:i') }}</td></tr>@endforeach</tbody>
            </table>
        </div>
    </div></div>
</x-app-layout>
