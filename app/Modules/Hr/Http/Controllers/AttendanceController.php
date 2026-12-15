<?php

namespace App\Modules\Hr\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\DutyRoster;
use App\Models\Shift;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Modules\Hr\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $service) {}

    public function index(Request $request): View
    {
        $date = $request->input('date', now()->toDateString());
        $staff = Staff::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'employee_no']);
        $attendances = StaffAttendance::query()->with('staff')->whereDate('attendance_date', $date)->orderBy('staff_id')->get();
        $rosters = DutyRoster::query()->with(['staff', 'shift'])->whereDate('roster_date', $date)->get();
        $shifts = Shift::query()->where('is_active', true)->orderBy('name')->get();

        return view('hr.attendance', compact('date', 'staff', 'attendances', 'rosters', 'shifts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'staff_id' => ['required', 'exists:staff,id'],
            'attendance_date' => ['required', 'date'],
            'status' => ['required', 'in:present,absent,late,half_day,leave'],
            'check_in' => ['nullable'],
            'check_out' => ['nullable'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $data['source'] = 'manual';
        $this->service->mark($data);

        return back()->with('status', 'Attendance marked.');
    }

    public function qrCheckIn(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_no' => ['required', 'string'],
            'attendance_date' => ['nullable', 'date'],
        ]);
        $this->service->qrCheckIn($data['employee_no'], $data['attendance_date'] ?? null);

        return back()->with('status', 'QR check-in recorded.');
    }

    public function storeRoster(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'staff_id' => ['required', 'exists:staff,id'],
            'shift_id' => ['nullable', 'exists:shifts,id'],
            'roster_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        DutyRoster::updateOrCreate(
            ['staff_id' => $data['staff_id'], 'roster_date' => $data['roster_date']],
            ['shift_id' => $data['shift_id'] ?? null, 'note' => $data['note'] ?? null, 'created_by' => $request->user()->id, 'branch_id' => $data['branch_id'] ?? null]
        );

        return back()->with('status', 'Roster saved.');
    }
}
