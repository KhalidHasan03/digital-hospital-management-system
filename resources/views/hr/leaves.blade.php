<x-app-layout>
    <x-slot name="header">
        <div class="min-w-0">
            <p class="ui-kicker">Human Resources</p>
            <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">Leaves</h1>
            <p class="mt-1 text-sm text-ink-500">Manage leave types, requests and staff balances.</p>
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

            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div class="ui-card">
                    <div class="ui-card-header">
                        <div>
                            <h2 class="text-base font-semibold text-ink-900">Leave Type</h2>
                            <p class="mt-1 text-sm text-ink-500">Categories with their default allowance.</p>
                        </div>
                    </div>
                    <div class="ui-card-body">
                        <form method="POST" action="{{ route('hr.leave-types.store') }}" class="space-y-3">@csrf
                            <div>
                                <span class="ui-label">Name</span>
                                <input name="name" placeholder="Name" class="ui-input mt-1.5 h-11" required>
                            </div>
                            <div>
                                <span class="ui-label">Default days</span>
                                <input type="number" name="default_days" placeholder="Default days" class="ui-input mt-1.5 h-11 tabular-nums" min="0" required>
                            </div>
                            <button type="submit" class="ui-btn-primary">Save Type</button>
                        </form>
                        <div class="mt-4 border-t border-ink-100 pt-4">
                            <p class="ui-kicker">Configured types</p>
                            <ul class="mt-2 space-y-2 text-sm">@foreach($types as $t)<li class="flex items-center justify-between gap-3 rounded-lg border border-ink-100 bg-slate-50/70 px-3 py-2"><span class="font-medium text-ink-800">{{ $t->name }}</span><span class="ui-pill ui-pill-neutral tabular-nums">{{ $t->default_days }} days</span></li>@endforeach</ul>
                        </div>
                    </div>
                </div>

                <div class="ui-card md:col-span-2">
                    <div class="ui-card-header">
                        <div>
                            <h2 class="text-base font-semibold text-ink-900">Leave Request</h2>
                            <p class="mt-1 text-sm text-ink-500">Submit a leave request for a staff member.</p>
                        </div>
                    </div>
                    <div class="ui-card-body">
                        <form method="POST" action="{{ route('hr.leaves.request.store') }}" class="grid grid-cols-1 gap-3 md:grid-cols-2">@csrf
                            <div>
                                <span class="ui-label">Staff</span>
                                <select name="staff_id" class="ui-input ui-select-custom mt-1.5 h-11 pr-10" required><option value="">Staff</option>@foreach($staff as $member)<option value="{{ $member->id }}">{{ $member->name }}</option>@endforeach</select>
                            </div>
                            <div>
                                <span class="ui-label">Leave type</span>
                                <select name="leave_type_id" class="ui-input ui-select-custom mt-1.5 h-11 pr-10" required><option value="">Leave type</option>@foreach($types as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select>
                            </div>
                            <div>
                                <span class="ui-label">From</span>
                                <input type="date" name="from_date" class="ui-input mt-1.5 h-11" required>
                            </div>
                            <div>
                                <span class="ui-label">To</span>
                                <input type="date" name="to_date" class="ui-input mt-1.5 h-11" required>
                            </div>
                            <label class="ui-label md:col-span-2">Reason
                                <input name="reason" placeholder="Reason" class="ui-input mt-1.5 h-11">
                            </label>
                            <div class="md:col-span-2"><button type="submit" class="ui-btn-primary">Submit Request</button></div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="ui-card">
                <div class="ui-card-header">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900">Leave register</h2>
                        <p class="mt-1 text-sm text-ink-500">Review requests and check staff balances.</p>
                    </div>
                </div>
                <div class="ui-card-body">
                    <form method="GET" class="mb-4 flex flex-wrap items-end gap-2">
                        <div>
                            <span class="ui-label">Balance for staff</span>
                            <select name="balance_staff_id" class="ui-input ui-select-custom mt-1.5 h-10 pr-10 text-sm"><option value="">Select</option>@foreach($staff as $member)<option value="{{ $member->id }}" @selected(request('balance_staff_id')==$member->id)>{{ $member->name }}</option>@endforeach</select>
                        </div>
                        <button type="submit" class="ui-btn-secondary h-10">Show Balance</button>
                    </form>
                    @if(!empty($balances))
                        <div class="mb-4 flex flex-wrap items-center gap-2 text-sm">
                            <span class="ui-kicker">Balance (days)</span>
                            @foreach($types as $t)<span class="ui-pill ui-pill-neutral tabular-nums">{{ $t->name }}: {{ $balances[$t->id] ?? 0 }}</span>@endforeach
                        </div>
                    @endif
                    <div class="ui-table-wrap">
                        <table class="ui-table min-w-[900px]">
                            <thead><tr><th scope="col" class="ui-th">Staff</th><th scope="col" class="ui-th">Type</th><th scope="col" class="ui-th">From</th><th scope="col" class="ui-th">To</th><th scope="col" class="ui-th text-right">Days</th><th scope="col" class="ui-th">Status</th><th scope="col" class="ui-th">Action</th></tr></thead>
                            <tbody class="divide-y divide-ink-100 bg-white">
                                @forelse($requests as $r)
                                    <tr class="align-top hover:bg-slate-50/70">
                                        <td class="ui-td font-medium text-ink-900">{{ $r->staff?->name }}</td>
                                        <td class="ui-td">{{ $r->leaveType?->name }}</td>
                                        <td class="ui-td whitespace-nowrap tabular-nums">{{ $r->from_date?->format('Y-m-d') }}</td>
                                        <td class="ui-td whitespace-nowrap tabular-nums">{{ $r->to_date?->format('Y-m-d') }}</td>
                                        <td class="ui-td-num">{{ $r->days }}</td>
                                        <td class="ui-td"><x-ui.status-pill :status="$r->status" /></td>
                                        <td class="ui-td">
                                            @if($r->status==='pending')
                                                <form method="POST" action="{{ route('hr.leaves.decide', $r) }}" class="flex items-center gap-1">@csrf @method('PATCH')
                                                    <select name="status" class="ui-input ui-select-custom h-9 text-xs"><option value="approved">Approve</option><option value="rejected">Reject</option></select>
                                                    <input name="admin_note" placeholder="Note" class="ui-input h-9 text-xs">
                                                    <button type="submit" class="ui-btn-primary px-3 py-1.5 text-xs">Save</button>
                                                </form>
                                            @else
                                                <span class="text-xs text-ink-500">{{ $r->admin_note }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="px-5 py-10"><x-ui.empty-state title="No leave requests" description="Submitted requests will appear here for review." /></td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3 border-t border-ink-200 pt-3">{{ $requests->links() }}</div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
