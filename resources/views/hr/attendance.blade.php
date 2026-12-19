<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">HR - Attendance & Duty Roster</h2></x-slot>
    <div class="py-6"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
        <div class="bg-white shadow-sm sm:rounded-lg p-4 text-sm space-x-4">
            <a class="text-indigo-600 underline font-semibold" href="{{ route('hr.attendance.index') }}">Attendance</a>
            <a class="text-indigo-600 underline" href="{{ route('hr.leaves.index') }}">Leaves</a>
            <a class="text-indigo-600 underline" href="{{ route('hr.payroll.index') }}">Payroll</a>
        </div>
        @if(session('status'))<div class="bg-green-50 text-green-800 p-3 rounded">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="bg-red-50 text-red-800 p-3 rounded text-sm">{{ $errors->first() }}</div>@endif
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold mb-3">Mark Attendance (Manual)</h3>
                <form method="POST" action="{{ route('hr.attendance.store') }}" class="space-y-2">@csrf
                    <select name="staff_id" class="w-full rounded border-gray-300" required><option value="">Select staff</option>@foreach($staff as $member)<option value="{{ $member->id }}">{{ $member->name }} ({{ $member->employee_no }})</option>@endforeach</select>
                    <input type="date" name="attendance_date" value="{{ $date }}" class="w-full rounded border-gray-300" required />
                    <select name="status" class="w-full rounded border-gray-300">@foreach(['present','absent','late','half_day','leave'] as $s)<option value="{{ $s }}">{{ $s }}</option>@endforeach</select>
                    <div class="grid grid-cols-2 gap-2"><input type="time" name="check_in" class="rounded border-gray-300" /><input type="time" name="check_out" class="rounded border-gray-300" /></div>
                    <input name="note" placeholder="Note" class="w-full rounded border-gray-300" />
                    <button class="px-4 py-2 bg-indigo-600 text-white rounded">Save</button>
                </form>
            </div>
            <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                <div>
                    <h3 class="font-semibold mb-3">QR Check-in (simulated)</h3>
                    <form method="POST" action="{{ route('hr.attendance.qr') }}" class="space-y-2">@csrf
                        <input name="employee_no" placeholder="Employee No (e.g. EMP-0001)" class="w-full rounded border-gray-300" required />
                        <input type="date" name="attendance_date" value="{{ $date }}" class="w-full rounded border-gray-300" />
                        <button class="px-4 py-2 bg-gray-800 text-white rounded">Check in</button>
                    </form>
                </div>
                <div>
                    <h3 class="font-semibold mb-3">Duty Roster</h3>
                    <form method="POST" action="{{ route('hr.roster.store') }}" class="space-y-2">@csrf
                        <select name="staff_id" class="w-full rounded border-gray-300" required><option value="">Select staff</option>@foreach($staff as $member)<option value="{{ $member->id }}">{{ $member->name }}</option>@endforeach</select>
                        <input type="date" name="roster_date" value="{{ $date }}" class="w-full rounded border-gray-300" required />
                        <select name="shift_id" class="w-full rounded border-gray-300"><option value="">No shift</option>@foreach($shifts as $shift)<option value="{{ $shift->id }}">{{ $shift->name }}</option>@endforeach</select>
                        <input name="note" placeholder="Note" class="w-full rounded border-gray-300" />
                        <button class="px-4 py-2 bg-indigo-600 text-white rounded">Save Roster</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="bg-white shadow-sm sm:rounded-lg p-6">
            <form method="GET" class="flex flex-wrap items-end gap-2 mb-4"><div><label class="text-sm block">Date</label><input type="date" name="date" value="{{ $date }}" class="rounded border-gray-300" /></div><button class="px-4 py-2 bg-gray-800 text-white rounded">Filter</button>@if(request()->filled('date'))<a href="{{ route('hr.attendance.index') }}" class="px-4 py-2 border rounded text-gray-600">Reset filters</a>@endif</form>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <h3 class="font-semibold mb-2">Attendance ({{ $date }})</h3>
                    <table class="min-w-full text-sm"><thead class="bg-gray-50"><tr><th class="p-2 text-left">Staff</th><th class="p-2">Status</th><th class="p-2">In</th><th class="p-2">Out</th><th class="p-2">Source</th></tr></thead>
                    <tbody>@forelse($attendances as $a)<tr class="border-t"><td class="p-2">{{ $a->staff?->name }}</td><td class="p-2">{{ $a->status }}</td><td class="p-2">{{ $a->check_in }}</td><td class="p-2">{{ $a->check_out }}</td><td class="p-2">{{ $a->source }}</td></tr>@empty<tr><td class="p-3" colspan="5">No attendance.</td></tr>@endforelse</tbody></table>
                </div>
                <div>
                    <h3 class="font-semibold mb-2">Duty Roster ({{ $date }})</h3>
                    <table class="min-w-full text-sm"><thead class="bg-gray-50"><tr><th class="p-2 text-left">Staff</th><th class="p-2">Shift</th><th class="p-2">Note</th></tr></thead>
                    <tbody>@forelse($rosters as $r)<tr class="border-t"><td class="p-2">{{ $r->staff?->name }}</td><td class="p-2">{{ $r->shift?->name ?? '-' }}</td><td class="p-2">{{ $r->note }}</td></tr>@empty<tr><td class="p-3" colspan="3">No roster entries.</td></tr>@endforelse</tbody></table>
                </div>
            </div>
        </div>
    </div></div>
</x-app-layout>
