<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">OPD Visit {{ $visit->opd_no }}</h2></x-slot>
    <div class="py-6"><div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if(session('status'))<div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>@endif
        <div class="bg-white p-6 shadow-sm rounded grid grid-cols-2 gap-3 text-sm">
            <div><strong>OPD No:</strong> {{ $visit->opd_no }}</div><div><strong>Status:</strong> {{ $visit->status }}</div>
            <div><strong>Patient:</strong> {{ $visit->patient?->name }} ({{ $visit->patient?->patient_no }})</div><div><strong>Doctor:</strong> {{ $visit->doctor?->name }}</div>
            <div><strong>Visit At:</strong> {{ optional($visit->visit_at)->format('Y-m-d H:i') }}</div><div><strong>Fee:</strong> {{ number_format((float)$visit->consultation_fee,2) }}</div>
            <div><strong>Appointment:</strong> {{ $visit->appointment?->appointment_no ?? '-' }}</div><div><strong>Invoice:</strong> {{ $visit->invoice?->invoice_no ?? '-' }}</div>
            <div class="col-span-2"><strong>Symptoms:</strong> {{ $visit->symptoms }}</div>
            <div class="col-span-2"><strong>Notes:</strong> {{ $visit->notes }}</div>
        </div>
    </div></div>
</x-app-layout>
