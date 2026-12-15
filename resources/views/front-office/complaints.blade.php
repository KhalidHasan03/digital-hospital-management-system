<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Front Office - Complaints</h2></x-slot>
    <div class="py-6"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
        <div class="bg-white shadow-sm sm:rounded-lg p-4 text-sm space-x-4">
            <a class="text-indigo-600 underline" href="{{ route('front-office.visitors.index') }}">Visitors</a>
            <a class="text-indigo-600 underline" href="{{ route('front-office.phone-calls.index') }}">Phone Calls</a>
            <a class="text-indigo-600 underline" href="{{ route('front-office.postal.index') }}">Postal</a>
            <a class="text-indigo-600 underline font-semibold" href="{{ route('front-office.complaints.index') }}">Complaints</a>
        </div>
        @if(session('status'))<div class="bg-green-50 text-green-800 p-3 rounded">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="bg-red-50 text-red-800 p-3 rounded text-sm">{{ $errors->first() }}</div>@endif
        <div class="bg-white shadow-sm sm:rounded-lg p-6">
            <form method="POST" action="{{ route('front-office.complaints.store') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3">@csrf
                <input name="complainant_name" placeholder="Complainant name" class="rounded border-gray-300" required />
                <input name="phone" placeholder="Phone" class="rounded border-gray-300" />
                <input name="complaint_type" placeholder="Type" class="rounded border-gray-300" />
                <input name="source" placeholder="Source" class="rounded border-gray-300" />
                <input type="date" name="date" value="{{ now()->toDateString() }}" class="rounded border-gray-300" required />
                <select name="assigned_to" class="rounded border-gray-300"><option value="">Assign to (optional)</option>@foreach($staff as $member)<option value="{{ $member->id }}">{{ $member->name }}</option>@endforeach</select>
                <input name="description" placeholder="Description" class="rounded border-gray-300 md:col-span-2" />
                <div class="md:col-span-4"><button class="px-4 py-2 bg-indigo-600 text-white rounded">Save</button></div>
            </form>
        </div>
        <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
            <table class="min-w-full text-sm"><thead class="bg-gray-50"><tr><th class="p-3 text-left">Date</th><th class="p-3 text-left">Complainant</th><th class="p-3 text-left">Type</th><th class="p-3 text-left">Assigned</th><th class="p-3">Status</th><th class="p-3">Action</th></tr></thead>
            <tbody>@forelse($complaints as $complaint)<tr class="border-t align-top">
                <td class="p-3">{{ $complaint->date?->format('Y-m-d') }}</td>
                <td class="p-3">{{ $complaint->complainant_name }}<div class="text-xs text-gray-500">{{ $complaint->phone }}</div><div class="text-xs text-gray-500">{{ $complaint->description }}</div></td>
                <td class="p-3">{{ $complaint->complaint_type }}</td>
                <td class="p-3">{{ $complaint->assignee?->name ?? '-' }}</td>
                <td class="p-3">{{ $complaint->status }}</td>
                <td class="p-3"><form method="POST" action="{{ route('front-office.complaints.update', $complaint) }}" class="space-y-1">@csrf @method('PATCH')
                    <select name="status" class="rounded border-gray-300 text-xs">@foreach(['open','in_progress','resolved'] as $s)<option value="{{ $s }}" @selected($complaint->status===$s)>{{ $s }}</option>@endforeach</select>
                    <input name="action_taken" value="{{ $complaint->action_taken }}" placeholder="Action taken" class="rounded border-gray-300 text-xs w-full" />
                    <button class="px-2 py-1 bg-gray-800 text-white rounded text-xs">Update</button>
                </form></td>
            </tr>@empty<tr><td class="p-4" colspan="6">No complaints.</td></tr>@endforelse</tbody></table>
        </div>
        <div>{{ $complaints->links() }}</div>
    </div></div>
</x-app-layout>
