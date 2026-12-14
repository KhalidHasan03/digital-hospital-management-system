<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Patient: {{ $patient->name }} ({{ $patient->patient_no }})</h2>
            <div class="space-x-2">
                @can('patients.edit')<a href="{{ route('patients.edit',$patient) }}" class="px-3 py-2 bg-blue-600 text-white rounded">Edit</a>@endcan
                @can('patients.view')<a href="{{ route('patients.id-card',$patient) }}" class="px-3 py-2 bg-gray-800 text-white rounded">ID Card</a>@endcan
            </div>
        </div>
    </x-slot>
    <div class="py-6"><div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if(session('status'))<div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>@endif
        <div class="bg-white p-6 shadow-sm rounded grid grid-cols-2 gap-3 text-sm">
            <div><strong>Patient No:</strong> {{ $patient->patient_no }}</div>
            <div><strong>Status:</strong> {{ $patient->is_dead ? 'Deceased' : ($patient->is_active ? 'Active' : 'Disabled') }}</div>
            <div><strong>Name:</strong> {{ $patient->name }}</div>
            <div><strong>Guardian:</strong> {{ $patient->guardian_name }}</div>
            <div><strong>Phone:</strong> {{ $patient->phone }}</div>
            <div><strong>DOB:</strong> {{ optional($patient->dob)->format('Y-m-d') }}</div>
            <div><strong>Gender:</strong> {{ $patient->gender }}</div>
            <div><strong>Blood Group:</strong> {{ $patient->blood_group }}</div>
            <div><strong>TPA:</strong> {{ $patient->tpaOrganization?->name }}</div>
            <div><strong>TPA Member No:</strong> {{ $patient->tpa_member_no }}</div>
            <div class="col-span-2"><strong>Address:</strong> {{ $patient->address }}</div>
            <div class="col-span-2"><strong>Allergies:</strong> {{ $patient->allergies }}</div>
            <div class="col-span-2"><strong>Remarks:</strong> {{ $patient->remarks }}</div>
        </div>
        <div class="bg-white p-6 shadow-sm rounded flex gap-2">
            @can('patients.edit')
            <form method="POST" action="{{ route('patients.toggle-active',$patient) }}">@csrf @method('PATCH')<button class="px-3 py-2 bg-yellow-600 text-white rounded">{{ $patient->is_active ? 'Disable' : 'Enable' }}</button></form>
            <form method="POST" action="{{ route('patients.mark-deceased',$patient) }}">@csrf @method('PATCH')<button class="px-3 py-2 bg-red-700 text-white rounded" onclick="return confirm('Mark deceased?')">Mark Deceased</button></form>
            @endcan
            @can('patients.delete')
            <form method="POST" action="{{ route('patients.destroy',$patient) }}">@csrf @method('DELETE')<button class="px-3 py-2 bg-red-600 text-white rounded" onclick="return confirm('Delete patient?')">Delete</button></form>
            @endcan
        </div>
    </div></div>
</x-app-layout>
