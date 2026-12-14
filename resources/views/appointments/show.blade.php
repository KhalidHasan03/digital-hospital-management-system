<x-app-layout>
    <x-slot name="header"><div class="flex justify-between items-center"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Appointment {{ $appointment->appointment_no }}</h2><a href="{{ route('opd.visits.create',['appointment_id'=>$appointment->id]) }}" class="px-3 py-2 bg-green-700 text-white rounded">Register OPD Visit</a></div></x-slot>
    <div class="py-6"><div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if(session('status'))<div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>@endif
        <div class="bg-white p-6 shadow-sm rounded grid grid-cols-2 gap-3 text-sm">
            <div><strong>Appointment No:</strong> {{ $appointment->appointment_no }}</div>
            <div><strong>Status:</strong> {{ $appointment->status }}</div>
            <div><strong>Patient:</strong> {{ $appointment->patient?->name }} ({{ $appointment->patient?->patient_no }})</div>
            <div><strong>Doctor:</strong> {{ $appointment->doctor?->name }}</div>
            <div><strong>Date:</strong> {{ optional($appointment->appointment_date)->format('Y-m-d') }}</div>
            <div><strong>Time:</strong> {{ $appointment->start_time }} - {{ $appointment->end_time }}</div>
            <div><strong>Queue Token:</strong> {{ $appointment->queue_token }}</div>
            <div><strong>Source:</strong> {{ $appointment->source }}</div>
            <div class="col-span-2"><strong>Reason:</strong> {{ $appointment->reason }}</div>
            <div class="col-span-2"><strong>Notes:</strong> {{ $appointment->notes }}</div>
        </div>
        @can('appointments.edit')
        <div class="bg-white p-6 shadow-sm rounded">
            <form method="POST" action="{{ route('appointments.status',$appointment) }}" class="flex gap-2 items-center">@csrf @method('PATCH')
                <select name="status" class="border rounded p-2">@foreach(['scheduled','checked_in','completed','cancelled','no_show'] as $s)<option value="{{$s}}" @selected($appointment->status===$s)>{{$s}}</option>@endforeach</select>
                <button class="px-4 py-2 bg-gray-800 text-white rounded">Update Status</button>
            </form>
        </div>
        @endcan
    </div></div>
</x-app-layout>
