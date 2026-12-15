<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">HR - Leaves</h2></x-slot>
    <div class="py-6"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
        <div class="bg-white shadow-sm sm:rounded-lg p-4 text-sm space-x-4">
            <a class="text-indigo-600 underline" href="{{ route('hr.attendance.index') }}">Attendance</a>
            <a class="text-indigo-600 underline font-semibold" href="{{ route('hr.leaves.index') }}">Leaves</a>
            <a class="text-indigo-600 underline" href="{{ route('hr.payroll.index') }}">Payroll</a>
        </div>
        @if(session('status'))<div class="bg-green-50 text-green-800 p-3 rounded">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="bg-red-50 text-red-800 p-3 rounded text-sm">{{ $errors->first() }}</div>@endif
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold mb-3">Leave Type</h3>
                <form method="POST" action="{{ route('hr.leaves.types.store') }}" class="space-y-2">@csrf
                    <input name="name" placeholder="Name" class="w-full rounded border-gray-300" required />
                    <input type="number" name="default_days" placeholder="Default days" class="w-full rounded border-gray-300" min="0" required />
                    <button class="px-4 py-2 bg-indigo-600 text-white rounded">Save Type</button>
                </form>
                <ul class="mt-3 text-sm list-disc pl-5">@foreach($types as $t)<li>{{ $t->name }} ({{ $t->default_days }} days)</li>@endforeach</ul>
            </div>
            <div class="bg-white shadow-sm sm:rounded-lg p-6 md:col-span-2">
                <h3 class="font-semibold mb-3">Leave Request</h3>
                <form method="POST" action="{{ route('hr.leaves.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-2">@csrf
                    <select name="staff_id" class="rounded border-gray-300" required><option value="">Staff</option>@foreach($staff as $member)<option value="{{ $member->id }}">{{ $member->name }}</option>@endforeach</select>
                    <select name="leave_type_id" class="rounded border-gray-300" required><option value="">Leave type</option>@foreach($types as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select>
                    <input type="date" name="from_date" class="rounded border-gray-300" required />
                    <input type="date" name="to_date" class="rounded border-gray-300" required />
                    <input name="reason" placeholder="Reason" class="rounded border-gray-300 md:col-span-2" />
                    <div class="md:col-span-2"><button class="px-4 py-2 bg-indigo-600 text-white rounded">Submit Request</button></div>
                </form>
            </div>
        </div>
        <div class="bg-white shadow-sm sm:rounded-lg p-6">
            <form method="GET" class="flex gap-2 items-end mb-4"><div><label class="text-sm block">Balance for staff</label><select name="balance_staff_id" class="rounded border-gray-300"><option value="">Select</option>@foreach($staff as $member)<option value="{{ $member->id }}" @selected(request('balance_staff_id')==$member->id)>{{ $member->name }}</option>@endforeach</select></div><button class="px-4 py-2 bg-gray-800 text-white rounded">Show Balance</button></form>
            @if(!empty($balances))<div class="mb-4 text-sm">Balance (days): @foreach($types as $t)<span class="inline-block mr-3 px-2 py-1 bg-gray-100 rounded">{{ $t->name }}: {{ $balances[$t->id] ?? 0 }}</span>@endforeach</div>@endif
            <div class="overflow-x-auto"><table class="min-w-full text-sm"><thead class="bg-gray-50"><tr><th class="p-2 text-left">Staff</th><th class="p-2">Type</th><th class="p-2">From</th><th class="p-2">To</th><th class="p-2">Days</th><th class="p-2">Status</th><th class="p-2">Action</th></tr></thead>
            <tbody>@forelse($requests as $r)<tr class="border-t"><td class="p-2">{{ $r->staff?->name }}</td><td class="p-2">{{ $r->leaveType?->name }}</td><td class="p-2">{{ $r->from_date?->format('Y-m-d') }}</td><td class="p-2">{{ $r->to_date?->format('Y-m-d') }}</td><td class="p-2">{{ $r->days }}</td><td class="p-2">{{ $r->status }}</td><td class="p-2">
                @if($r->status==='pending')
                <form method="POST" action="{{ route('hr.leaves.decide', $r) }}" class="flex gap-1 items-center">@csrf @method('PATCH')
                    <select name="status" class="rounded border-gray-300 text-xs"><option value="approved">Approve</option><option value="rejected">Reject</option></select>
                    <input name="admin_note" placeholder="Note" class="rounded border-gray-300 text-xs" />
                    <button class="px-2 py-1 bg-gray-800 text-white rounded text-xs">Save</button>
                </form>
                @else
                <span class="text-xs text-gray-500">{{ $r->admin_note }}</span>
                @endif
            </td></tr>@empty<tr><td class="p-3" colspan="7">No leave requests.</td></tr>@endforelse</tbody></table></div>
            <div class="mt-3">{{ $requests->links() }}</div>
        </div>
    </div></div>
</x-app-layout>
