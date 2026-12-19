<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">HR - Payroll</h2></x-slot>
    <div class="py-6"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
        <div class="bg-white shadow-sm sm:rounded-lg p-4 text-sm space-x-4">
            <a class="text-indigo-600 underline" href="{{ route('hr.attendance.index') }}">Attendance</a>
            <a class="text-indigo-600 underline" href="{{ route('hr.leaves.index') }}">Leaves</a>
            <a class="text-indigo-600 underline font-semibold" href="{{ route('hr.payroll.index') }}">Payroll</a>
        </div>
        @if(session('status'))<div class="bg-green-50 text-green-800 p-3 rounded">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="bg-red-50 text-red-800 p-3 rounded text-sm">{{ $errors->first() }}</div>@endif
        <div class="bg-white shadow-sm sm:rounded-lg p-6">
            <h3 class="font-semibold mb-3">Generate Payroll (basic + allowance - deduction)</h3>
            <form method="POST" action="{{ route('hr.payroll.generate') }}">@csrf
                <div class="mb-3"><label class="text-sm block">Month</label><input type="month" name="month" value="{{ $month }}" class="rounded border-gray-300" required /></div>
                <div class="overflow-x-auto"><table class="min-w-full text-sm"><thead class="bg-gray-50"><tr><th class="p-2 text-left">Staff</th><th class="p-2">Basic</th><th class="p-2">Allowances</th><th class="p-2">Deductions</th></tr></thead>
                <tbody>@foreach($staff as $i => $member)<tr class="border-t">
                    <td class="p-2">{{ $member->name }}<div class="text-xs text-gray-500">{{ $member->employee_no }}</div><input type="hidden" name="rows[{{ $i }}][staff_id]" value="{{ $member->id }}" /></td>
                    <td class="p-2"><input type="number" step="0.01" min="0" name="rows[{{ $i }}][basic_salary]" value="0" class="rounded border-gray-300 w-32" /></td>
                    <td class="p-2"><input type="number" step="0.01" min="0" name="rows[{{ $i }}][allowances]" value="0" class="rounded border-gray-300 w-32" /></td>
                    <td class="p-2"><input type="number" step="0.01" min="0" name="rows[{{ $i }}][deductions]" value="0" class="rounded border-gray-300 w-32" /></td>
                </tr>@endforeach</tbody></table></div>
                <button class="mt-3 px-4 py-2 bg-indigo-600 text-white rounded">Generate / Update</button>
            </form>
        </div>
        <div class="bg-white shadow-sm sm:rounded-lg p-6">
            <form method="GET" class="flex flex-wrap items-end gap-2 mb-4"><div><label class="text-sm block">Month</label><input type="month" name="month" value="{{ $month }}" class="rounded border-gray-300" /></div><button class="px-4 py-2 bg-gray-800 text-white rounded">Filter</button>@if(request()->filled('month'))<a href="{{ route('hr.payroll.index') }}" class="px-4 py-2 border rounded text-gray-600">Reset filters</a>@endif</form>
            <div class="overflow-x-auto"><table class="min-w-full text-sm"><thead class="bg-gray-50"><tr><th class="p-2 text-left">Staff</th><th class="p-2">Month</th><th class="p-2">Basic</th><th class="p-2">Allow</th><th class="p-2">Deduct</th><th class="p-2">Net</th><th class="p-2">Status</th><th class="p-2">Actions</th></tr></thead>
            <tbody>@forelse($payrolls as $p)<tr class="border-t"><td class="p-2">{{ $p->staff?->name }}</td><td class="p-2">{{ $p->month }}</td><td class="p-2">{{ number_format((float)$p->basic_salary,2) }}</td><td class="p-2">{{ number_format((float)$p->allowances,2) }}</td><td class="p-2">{{ number_format((float)$p->deductions,2) }}</td><td class="p-2 font-semibold">{{ number_format((float)$p->net_salary,2) }}</td><td class="p-2">{{ $p->status }}</td><td class="p-2 space-x-2">
                <a class="text-indigo-600 underline" href="{{ route('hr.payroll.payslip', $p) }}">Payslip PDF</a>
                @if($p->status!=='paid')<form method="POST" action="{{ route('hr.payroll.paid', $p) }}" class="inline">@csrf<button class="text-green-700 underline">Mark Paid</button></form>@endif
            </td></tr>@empty<tr><td class="p-3" colspan="8">No payroll rows for this month.</td></tr>@endforelse</tbody></table></div>
        </div>
    </div></div>
</x-app-layout>
