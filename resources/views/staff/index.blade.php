<x-app-layout>
    <x-slot name="header"><div class="flex justify-between items-center"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Staff</h2>@can('staff.add')<a href="{{ route('staff.create') }}" class="px-4 py-2 bg-indigo-600 text-white rounded">Add Staff</a>@endcan</div></x-slot>
    <div class="py-6"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8">@if(session('status'))<div class="p-3 mb-4 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>@endif
        <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto"><table class="min-w-full text-sm">
            <thead><tr class="border-b text-left"><th class="p-3">Emp No</th><th class="p-3">Name</th><th class="p-3">Email</th><th class="p-3">Department</th><th class="p-3">Roles</th><th class="p-3">Actions</th></tr></thead>
            <tbody>@foreach($staff as $s)<tr class="border-b"><td class="p-3">{{ $s->employee_no }}</td><td class="p-3">{{ $s->name }}</td><td class="p-3">{{ $s->email }}</td><td class="p-3">{{ $s->department?->name }}</td><td class="p-3">{{ $s->user?->roles?->pluck('name')->join(', ') }}</td><td class="p-3 space-x-2">@can('staff.view')<a class="text-indigo-600" href="{{ route('staff.show',$s) }}">View</a>@endcan @can('staff.edit')<a class="text-blue-600" href="{{ route('staff.edit',$s) }}">Edit</a>@endcan</td></tr>@endforeach</tbody>
        </table></div><div class="mt-4">{{ $staff->links() }}</div>
    </div></div>
</x-app-layout>
