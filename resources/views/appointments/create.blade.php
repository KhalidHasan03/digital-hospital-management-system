<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">New Appointment</h2></x-slot>
    <div class="py-6"><div class="max-w-3xl mx-auto sm:px-6 lg:px-8"><div class="bg-white p-6 shadow-sm rounded">
        @if($errors->any())<div class="mb-4 p-3 bg-red-100 text-red-800 rounded"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
        <form method="POST" action="{{ route('appointments.store') }}" class="grid grid-cols-2 gap-4">
            @csrf
            <label class="col-span-2">Patient*<select name="patient_id" class="border rounded w-full p-2" required><option value="">Select</option>@foreach($patients as $p)<option value="{{$p->id}}" @selected(old('patient_id')==$p->id)>{{$p->patient_no}} - {{$p->name}}</option>@endforeach</select></label>
            <label>Doctor*<select name="doctor_id" class="border rounded w-full p-2" required><option value="">Select</option>@foreach($doctors as $d)<option value="{{$d->id}}" @selected(old('doctor_id')==$d->id)>{{$d->name}} ({{ $d->consultation_fee }})</option>@endforeach</select></label>
            <label>Date*<input type="date" name="appointment_date" value="{{ old('appointment_date', now()->toDateString()) }}" class="border rounded w-full p-2" required></label>
            <label>Start Time<input type="time" name="start_time" value="{{ old('start_time') }}" class="border rounded w-full p-2"></label>
            <label>End Time<input type="time" name="end_time" value="{{ old('end_time') }}" class="border rounded w-full p-2"></label>
            <label>Fee<input type="number" step="0.01" min="0" name="fee" value="{{ old('fee',0) }}" class="border rounded w-full p-2"></label>
            <label>Source<input name="source" value="{{ old('source','front_office') }}" class="border rounded w-full p-2"></label>
            <label class="col-span-2">Reason<textarea name="reason" class="border rounded w-full p-2">{{ old('reason') }}</textarea></label>
            <label class="col-span-2">Notes<textarea name="notes" class="border rounded w-full p-2">{{ old('notes') }}</textarea></label>
            <div class="col-span-2 text-sm text-gray-600">If fee &gt; 0, an invoice is created automatically (1:1).</div>
            <div class="col-span-2"><button class="px-4 py-2 bg-indigo-600 text-white rounded">Create Appointment</button></div>
        </form>
    </div></div></div>
</x-app-layout>
