<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Bed Status Board</h2></x-slot>
    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="flex gap-6 text-sm">
                    <div><span class="text-gray-500">Total beds:</span> <strong>{{ $occupancy['total'] }}</strong></div>
                    <div><span class="text-gray-500">Occupied:</span> <strong>{{ $occupancy['occupied'] }}</strong></div>
                    <div><span class="text-gray-500">Available:</span> <strong>{{ $occupancy['available'] }}</strong></div>
                    <div><span class="text-gray-500">Occupancy:</span> <strong>{{ $occupancy['percent'] }}%</strong></div>
                </div>
            </div>
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <table class="min-w-full text-sm">
                    <thead><tr class="border-b"><th class="text-left py-2">Bed</th><th class="text-left">Group/Floor</th><th class="text-left">Type</th><th class="text-left">Status</th><th class="text-left">Patient</th></tr></thead>
                    <tbody>
                    @foreach($beds as $bed)
                        @php $a = $allotments->get($bed->id); $isOccupied = $a !== null; @endphp
                        <tr class="border-b">
                            <td class="py-2">{{ $bed->name }} <span class="text-xs text-gray-500">({{ $bed->code }})</span></td>
                            <td>{{ $bed->bedGroup?->name }} / {{ $bed->bedGroup?->floor?->name }}</td>
                            <td>{{ $bed->bedType?->name }}</td>
                            <td>
                                <span class="px-2 py-1 rounded text-xs {{ $isOccupied ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800' }}">
                                    {{ $isOccupied ? 'Occupied' : ($bed->status ?? 'available') }}
                                </span>
                            </td>
                            <td>@if($a) {{ $a->patient?->name }} ({{ $a->patient?->uhid }}) @else - @endif</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
