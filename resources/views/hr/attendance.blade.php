<x-app-layout>
    <x-slot name="header">
        <div class="min-w-0">
            <p class="ui-kicker">Human Resources</p>
            <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">Attendance &amp; Duty Roster</h1>
            <p class="mt-1 text-sm text-ink-500">Record attendance, QR check-ins and staff duty shifts.</p>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <div class="ui-card p-2">
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('hr.attendance.index') }}" class="inline-flex items-center rounded-lg px-4 py-2 text-sm font-semibold {{ request()->routeIs('hr.attendance.*') ? 'bg-brand-50 text-brand-800 ring-1 ring-brand-200' : 'text-ink-600 hover:bg-slate-50' }}">Attendance</a>
                    <a href="{{ route('hr.leaves.index') }}" class="inline-flex items-center rounded-lg px-4 py-2 text-sm font-semibold {{ request()->routeIs('hr.leaves.*') ? 'bg-brand-50 text-brand-800 ring-1 ring-brand-200' : 'text-ink-600 hover:bg-slate-50' }}">Leaves</a>
                    <a href="{{ route('hr.payroll.index') }}" class="inline-flex items-center rounded-lg px-4 py-2 text-sm font-semibold {{ request()->routeIs('hr.payroll.*') ? 'bg-brand-50 text-brand-800 ring-1 ring-brand-200' : 'text-ink-600 hover:bg-slate-50' }}">Payroll</a>
                </div>
            </div>

            @if(session('status'))
                <x-ui.banner tone="success">{{ session('status') }}</x-ui.banner>
            @endif
            @if($errors->any())
                <x-ui.banner tone="danger">{{ $errors->first() }}</x-ui.banner>
            @endif

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="ui-card">
                    <div class="ui-card-header">
                        <div>
                            <h2 class="text-base font-semibold text-ink-900">Mark Attendance (Manual)</h2>
                            <p class="mt-1 text-sm text-ink-500">Enter attendance for a staff member on a chosen date.</p>
                        </div>
                    </div>
                    <div class="ui-card-body">
                        <form method="POST" action="{{ route('hr.attendance.store') }}" class="space-y-3">@csrf
                            <div>
                                <span class="ui-label">Staff</span>
                                <select name="staff_id" class="ui-input ui-select-custom mt-1.5 h-11 pr-10" required><option value="">Select staff</option>@foreach($staff as $member)<option value="{{ $member->id }}">{{ $member->name }} ({{ $member->employee_no }})</option>@endforeach</select>
                            </div>
                            <div>
                                <span class="ui-label">Date</span>
                                <input type="date" name="attendance_date" value="{{ $date }}" class="ui-input mt-1.5 h-11" required>
                            </div>
                            <div>
                                <span class="ui-label">Status</span>
                                <select name="status" class="ui-input ui-select-custom mt-1.5 h-11 pr-10">@foreach(['present','absent','late','half_day','leave'] as $s)<option value="{{ $s }}">{{ $s }}</option>@endforeach</select>
                            </div>
                            <div>
                                <span class="ui-label">Check in / Check out</span>
                                <div class="mt-1.5 grid grid-cols-2 gap-2">
                                    <input type="time" name="check_in" class="ui-input h-11 tabular-nums">
                                    <input type="time" name="check_out" class="ui-input h-11 tabular-nums">
                                </div>
                            </div>
                            <div>
                                <span class="ui-label">Note</span>
                                <input name="note" placeholder="Note" class="ui-input mt-1.5 h-11">
                            </div>
                            <button type="submit" class="ui-btn-primary">Save</button>
                        </form>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="ui-card">
                        <div class="ui-card-header">
                            <div>
                                <h2 class="text-base font-semibold text-ink-900">QR Check-in (simulated)</h2>
                                <p class="mt-1 text-sm text-ink-500">Check staff in using their employee number.</p>
                            </div>
                        </div>
                        <div class="ui-card-body">
                            <form method="POST" action="{{ route('hr.attendance.qr') }}" class="space-y-3">@csrf
                                <div>
                                    <span class="ui-label">Employee No</span>
                                    <input name="employee_no" placeholder="Employee No (e.g. EMP-0001)" class="ui-input mt-1.5 h-11" required>
                                </div>
                                <div>
                                    <span class="ui-label">Date</span>
                                    <input type="date" name="attendance_date" value="{{ $date }}" class="ui-input mt-1.5 h-11">
                                </div>
                                <button type="submit" class="ui-btn-secondary">Check in</button>
                            </form>
                        </div>
                    </div>

                    <div class="ui-card">
                        <div class="ui-card-header">
                            <div>
                                <h2 class="text-base font-semibold text-ink-900">Duty Roster</h2>
                                <p class="mt-1 text-sm text-ink-500">Assign a shift to a staff member.</p>
                            </div>
                        </div>
                        <div class="ui-card-body">
                            <form method="POST" action="{{ route('hr.attendance.roster.store') }}" class="space-y-3">@csrf
                                <div>
                                    <span class="ui-label">Staff</span>
                                    <select name="staff_id" class="ui-input ui-select-custom mt-1.5 h-11 pr-10" required><option value="">Select staff</option>@foreach($staff as $member)<option value="{{ $member->id }}">{{ $member->name }}</option>@endforeach</select>
                                </div>
                                <div>
                                    <span class="ui-label">Date</span>
                                    <input type="date" name="roster_date" value="{{ $date }}" class="ui-input mt-1.5 h-11" required>
                                </div>
                                <div>
                                    <span class="ui-label">Shift</span>
                                    <select name="shift_id" class="ui-input ui-select-custom mt-1.5 h-11 pr-10"><option value="">No shift</option>@foreach($shifts as $shift)<option value="{{ $shift->id }}">{{ $shift->name }}</option>@endforeach</select>
                                </div>
                                <div>
                                    <span class="ui-label">Note</span>
                                    <input name="note" placeholder="Note" class="ui-input mt-1.5 h-11">
                                </div>
                                <button type="submit" class="ui-btn-primary">Save Roster</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div class="ui-card">
                <div class="ui-card-header">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900">Daily view</h2>
                        <p class="mt-1 text-sm text-ink-500">Attendance and roster entries for the selected date.</p>
                    </div>
                </div>
                <div class="ui-card-body">
                    <form method="GET" class="mb-4 flex flex-wrap items-end gap-2">
                        <div>
                            <span class="ui-label">Date</span>
                            <input type="date" name="date" value="{{ $date }}" class="ui-input mt-1.5 h-10 text-sm">
                        </div>
                        <button type="submit" class="ui-btn-secondary h-10">Filter</button>
                        @if(request()->filled('date'))<a href="{{ route('hr.attendance.index') }}" class="ui-btn-secondary h-10">Reset filters</a>@endif
                    </form>

                    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                        <div class="overflow-hidden rounded-xl border border-ink-200">
                            <div class="flex items-center justify-between gap-3 border-b border-ink-200 bg-slate-50/80 px-4 py-3">
                                <h3 class="text-sm font-semibold text-ink-900">Attendance ({{ $date }})</h3>
                                <span class="ui-pill ui-pill-neutral tabular-nums">{{ count($attendances) }}</span>
                            </div>
                            <div class="ui-table-wrap">
                                <table class="ui-table min-w-[560px]">
                                    <thead><tr><th scope="col" class="ui-th">Staff</th><th scope="col" class="ui-th">Status</th><th scope="col" class="ui-th">In</th><th scope="col" class="ui-th">Out</th><th scope="col" class="ui-th">Source</th></tr></thead>
                                    <tbody class="divide-y divide-ink-100 bg-white">
                                        @forelse($attendances as $a)
                                            <tr class="hover:bg-slate-50/70">
                                                <td class="ui-td font-medium text-ink-900">{{ $a->staff?->name }}</td>
                                                <td class="ui-td"><x-ui.status-pill :status="$a->status" /></td>
                                                <td class="ui-td whitespace-nowrap tabular-nums">{{ $a->check_in }}</td>
                                                <td class="ui-td whitespace-nowrap tabular-nums">{{ $a->check_out }}</td>
                                                <td class="ui-td text-ink-600">{{ $a->source }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="5" class="px-5 py-10"><x-ui.empty-state title="No attendance" description="Attendance entries for this date will appear here." /></td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="overflow-hidden rounded-xl border border-ink-200">
                            <div class="flex items-center justify-between gap-3 border-b border-ink-200 bg-slate-50/80 px-4 py-3">
                                <h3 class="text-sm font-semibold text-ink-900">Duty Roster ({{ $date }})</h3>
                                <span class="ui-pill ui-pill-neutral tabular-nums">{{ count($rosters) }}</span>
                            </div>
                            <div class="ui-table-wrap">
                                <table class="ui-table min-w-[480px]">
                                    <thead><tr><th scope="col" class="ui-th">Staff</th><th scope="col" class="ui-th">Shift</th><th scope="col" class="ui-th">Note</th></tr></thead>
                                    <tbody class="divide-y divide-ink-100 bg-white">
                                        @forelse($rosters as $r)
                                            <tr class="hover:bg-slate-50/70">
                                                <td class="ui-td font-medium text-ink-900">{{ $r->staff?->name }}</td>
                                                <td class="ui-td">{{ $r->shift?->name ?? '-' }}</td>
                                                <td class="ui-td text-ink-600">{{ $r->note }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="3" class="px-5 py-10"><x-ui.empty-state title="No roster entries" description="Assigned shifts for this date will appear here." /></td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
