<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Patient ID Card</h2></x-slot>
    <div class="py-6"><div class="max-w-xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white p-6 shadow-sm rounded border">
            <div class="flex justify-between items-start">
                <div>
                    <div class="text-lg font-bold">{{ config('app.name') }}</div>
                    <div class="text-sm text-gray-600">Patient ID Card</div>
                </div>
                @if($patient->qr_code_path)
                    <img src="{{ asset('storage/'.$patient->qr_code_path) }}" alt="QR" class="w-24 h-24">
                @endif
            </div>
            <div class="mt-4 grid grid-cols-2 gap-2 text-sm">
                <div><strong>Name:</strong> {{ $patient->name }}</div>
                <div><strong>Patient No:</strong> {{ $patient->patient_no }}</div>
                <div><strong>DOB:</strong> {{ optional($patient->dob)->format('Y-m-d') }}</div>
                <div><strong>Phone:</strong> {{ $patient->phone }}</div>
                <div><strong>Blood:</strong> {{ $patient->blood_group }}</div>
                <div><strong>Gender:</strong> {{ $patient->gender }}</div>
            </div>
            <div class="mt-4">
                @if($patient->barcode_path)
                    <img src="{{ asset('storage/'.$patient->barcode_path) }}" alt="Barcode" class="h-16">
                @endif
                <div class="text-xs text-gray-600 mt-1">{{ $patient->patient_no }}</div>
            </div>
            <div class="mt-4 print:hidden flex gap-2">
                <button onclick="window.print()" class="px-4 py-2 bg-gray-800 text-white rounded">Print</button>
                <a href="{{ route('patients.id-card.download', $patient) }}" class="px-4 py-2 bg-indigo-600 text-white rounded">Download</a>
            </div>
        </div>
    </div></div>
</x-app-layout>
