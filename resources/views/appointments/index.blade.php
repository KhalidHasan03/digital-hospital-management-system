<x-app-layout>
    <x-slot name="header"><div class="flex justify-between items-center"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Appointments</h2>@can('appointments.add')<a href="{{ route('appointments.create') }}" class="px-4 py-2 bg-indigo-600 text-white rounded">New Appointment</a>@endcan</div></x-slot>
    <div class="py-6"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if(session('status'))<div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>@endif
        <form method="GET" class="flex gap-2">
            <input type="date" name="date" value="{{ $date }}" class="border rounded p-2">
            <select name="doctor_id" class="border rounded p-2"><option value="">All doctors</option>@foreach($doctors as $d)<option value="{{$d->id}}" @selected($doctor==$d->id)>{{$d->name}}</option>@endforeach</select>
            <button class="px-4 py-2 bg-gray-800 text-white rounded">Filter</button>
        </form>
        <div class="bg-white shadow-sm rounded overflow-x-auto">
            <table class="min-w-full text-sm"><thead><tr class="border-b text-left"><th class="p-3">No</th><th class="p-3">Date/Time</th><th class="p-3">Token</th><th class="p-3">Patient</th><th class="p-3">Doctor</th><th class="p-3">Status</th><th class="p-3">Due</th><th class="p-3"></th></tr></thead>
            <tbody>@foreach($appointments as $a)
                <tr class="border-b"><td class="p-3">{{ $a->appointment_no }}</td><td class="p-3">{{ optional($a->appointment_date)->format('Y-m-d') }} {{ $a->start_time }}</td><td class="p-3">{{ $a->queue_token }}</td><td class="p-3">{{ $a->patient?->name }}</td><td class="p-3">{{ $a->doctor?->name }}</td><td class="p-3">{{ $a->status }}</td><td class="p-3">{{ $a->invoice ? number_format((float)$a->invoice->due_amount,2) : '-' }}</td><td class="p-3"><a class="text-indigo-600" href="{{ route('appointments.show',$a) }}">View</a></td></tr>
            @endforeach</tbody></table>
        </div>
        {{ $appointments->links() }}
    </div></div>
</x-app-layout>
