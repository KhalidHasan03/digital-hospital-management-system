<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Bed Status</h2></x-slot>
    <div class="py-6"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8"><div class="bg-white shadow-sm rounded overflow-x-auto">
        <table class="min-w-full text-sm"><thead><tr class="border-b text-left"><th class="p-3">Bed</th><th class="p-3">Type</th><th class="p-3">Group/Floor</th><th class="p-3">Status</th><th class="p-3">Current Patient</th><th class="p-3">Admission</th></tr></thead>
        <tbody>@foreach($beds as $bed)
            @php $a = $allotments[$bed->id] ?? null; @endphp
            <tr class="border-b">
                <td class="p-3">{{ $bed->name }}</td>
                <td class="p-3">{{ $bed->bedType?->name }}</td>
                <td class="p-3">{{ $bed->bedGroup?->name }} / {{ $bed->bedGroup?->floor?->name }}</td>
                <td class="p-3"><span class="px-2 py-1 rounded text-xs {{ $bed->status === 'available' ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800' }}">{{ $bed->status }}</span></td>
                <td class="p-3">{{ $a?->patient?->name ?? '-' }}</td>
                <td class="p-3">@if($a)<a class="text-indigo-600" href="{{ route('ipd.admissions.show',$a->admission) }}">{{ $a->admission?->ipd_no }}</a>@else - @endif</td>
            </tr>
        @endforeach</tbody></table>
    </div></div></div>
</x-app-layout>
