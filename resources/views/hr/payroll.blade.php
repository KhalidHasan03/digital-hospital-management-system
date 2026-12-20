<x-app-layout>
    <x-slot name="header">
        <div class="min-w-0">
            <p class="ui-kicker">Human Resources</p>
            <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">Payroll</h1>
            <p class="mt-1 text-sm text-ink-500">Generate monthly payroll and track payment status.</p>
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

            <div class="ui-card">
                <div class="ui-card-header">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900">Generate Payroll (basic + allowance - deduction)</h2>
                        <p class="mt-1 text-sm text-ink-500">Enter monthly components for each staff member.</p>
                    </div>
                </div>
                <div class="ui-card-body">
                    <form method="POST" action="{{ route('hr.payroll.generate') }}">@csrf
                        <div class="mb-4 max-w-xs">
                            <span class="ui-label">Month</span>
                            <input type="month" name="month" value="{{ $month }}" class="ui-input mt-1.5 h-11" required>
                        </div>
                        <div class="ui-table-wrap">
                            <table class="ui-table min-w-[720px]">
                                <thead><tr><th scope="col" class="ui-th">Staff</th><th scope="col" class="ui-th text-right">Basic</th><th scope="col" class="ui-th text-right">Allowances</th><th scope="col" class="ui-th text-right">Deductions</th></tr></thead>
                                <tbody class="divide-y divide-ink-100 bg-white">
                                    @foreach($staff as $i => $member)
                                        <tr class="hover:bg-slate-50/70">
                                            <td class="ui-td font-medium text-ink-900">
                                                {{ $member->name }}
                                                <div class="mt-0.5 text-xs tabular-nums text-ink-500">{{ $member->employee_no }}</div>
                                                <input type="hidden" name="rows[{{ $i }}][staff_id]" value="{{ $member->id }}" />
                                            </td>
                                            <td class="ui-td"><input type="number" step="0.01" min="0" name="rows[{{ $i }}][basic_salary]" value="0" class="ui-input ml-auto h-10 w-32 tabular-nums" /></td>
                                            <td class="ui-td"><input type="number" step="0.01" min="0" name="rows[{{ $i }}][allowances]" value="0" class="ui-input ml-auto h-10 w-32 tabular-nums" /></td>
                                            <td class="ui-td"><input type="number" step="0.01" min="0" name="rows[{{ $i }}][deductions]" value="0" class="ui-input ml-auto h-10 w-32 tabular-nums" /></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-4 flex items-center justify-end border-t border-ink-200 pt-4">
                            <button type="submit" class="ui-btn-primary">Generate / Update</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="ui-card">
                <div class="ui-card-header">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900">Payroll records</h2>
                        <p class="mt-1 text-sm text-ink-500">Generated payroll rows for the selected month.</p>
                    </div>
                </div>
                <div class="ui-card-body">
                    <form method="GET" class="mb-4 flex flex-wrap items-end gap-2">
                        <div>
                            <span class="ui-label">Month</span>
                            <input type="month" name="month" value="{{ $month }}" class="ui-input mt-1.5 h-10 text-sm">
                        </div>
                        <button type="submit" class="ui-btn-secondary h-10">Filter</button>
                        @if(request()->filled('month'))<a href="{{ route('hr.payroll.index') }}" class="ui-btn-secondary h-10">Reset filters</a>@endif
                    </form>
                    <div class="ui-table-wrap">
                        <table class="ui-table min-w-[980px]">
                            <thead><tr><th scope="col" class="ui-th">Staff</th><th scope="col" class="ui-th">Month</th><th scope="col" class="ui-th text-right">Basic</th><th scope="col" class="ui-th text-right">Allow</th><th scope="col" class="ui-th text-right">Deduct</th><th scope="col" class="ui-th text-right">Net</th><th scope="col" class="ui-th">Status</th><th scope="col" class="ui-th">Actions</th></tr></thead>
                            <tbody class="divide-y divide-ink-100 bg-white">
                                @forelse($payrolls as $p)
                                    <tr class="hover:bg-slate-50/70">
                                        <td class="ui-td font-medium text-ink-900">{{ $p->staff?->name }}</td>
                                        <td class="ui-td whitespace-nowrap tabular-nums">{{ $p->month }}</td>
                                        <td class="ui-td-num">{{ number_format((float)$p->basic_salary,2) }}</td>
                                        <td class="ui-td-num">{{ number_format((float)$p->allowances,2) }}</td>
                                        <td class="ui-td-num">{{ number_format((float)$p->deductions,2) }}</td>
                                        <td class="ui-td-num font-semibold">{{ number_format((float)$p->net_salary,2) }}</td>
                                        <td class="ui-td"><x-ui.status-pill :status="$p->status" /></td>
                                        <td class="ui-td whitespace-nowrap">
                                            <div class="flex flex-wrap items-center gap-3">
                                                <a class="ui-link text-sm font-semibold" href="{{ route('hr.payroll.payslip', $p) }}">Payslip PDF</a>
                                                @if($p->status!=='paid')
                                                    <form method="POST" action="{{ route('hr.payroll.paid', $p) }}" class="inline">@csrf
                                                        <button type="submit" class="ui-btn-secondary px-3 py-1.5 text-xs">Mark Paid</button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="px-5 py-10"><x-ui.empty-state title="No payroll rows" description="Generate payroll for the month to see records here." /></td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
