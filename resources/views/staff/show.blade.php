<x-app-layout>
    <x-slot name="header"><div class="flex justify-between items-center"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Staff: {{ $staff->name }}</h2>@can('staff.edit')<a href="{{ route('staff.edit',$staff) }}" class="px-3 py-2 bg-blue-600 text-white rounded">Edit</a>@endcan</div></x-slot>
    <div class="py-6"><div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if(session('status'))<div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>@endif
        <div class="bg-white p-6 shadow-sm rounded grid grid-cols-2 gap-3 text-sm">
            <div><strong>Employee No:</strong> {{ $staff->employee_no }}</div><div><strong>Active:</strong> {{ $staff->is_active ? 'Yes' : 'No' }}</div>
            <div><strong>Name:</strong> {{ $staff->name }}</div><div><strong>Email:</strong> {{ $staff->email }}</div>
            <div><strong>Phone:</strong> {{ $staff->phone }}</div><div><strong>Doctor:</strong> {{ $staff->is_doctor ? 'Yes' : 'No' }}</div>
            <div><strong>Department:</strong> {{ $staff->department?->name }}</div><div><strong>Designation:</strong> {{ $staff->designation?->name }}</div>
            <div><strong>Specialization:</strong> {{ $staff->specialization?->name }}</div><div><strong>Consultation Fee:</strong> {{ $staff->consultation_fee }}</div>
            <div class="col-span-2"><strong>Roles:</strong> {{ $staff->user?->roles?->pluck('name')->join(', ') }}</div>
            <div class="col-span-2"><strong>Branches:</strong> {{ $staff->user?->activeBranchMemberships?->pluck('name')->join(', ') ?: '-' }}</div>
        </div>
        @can('staff.delete')
        <form method="POST" action="{{ route('staff.destroy',$staff) }}" class="bg-white p-6 shadow-sm rounded">@csrf @method('DELETE')<button class="px-3 py-2 bg-red-600 text-white rounded" onclick="return confirm('Delete staff?')">Delete</button></form>
        @endcan
    </div></div>
</x-app-layout>
