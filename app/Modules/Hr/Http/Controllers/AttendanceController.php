<?php

namespace App\Modules\Hr\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\DutyRoster;
use App\Models\Shift;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Modules\Hr\Services\AttendanceService;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $service, private readonly BranchContext $branchContext) {}

    public function index(Request $request): View
    {
        abort_unless($this->branchContext->hasContext() || ! $this->branchContext->hasAnyActiveBranches(), 403);
        $filters = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $date = $filters['date'] ?? now()->toDateString();
        $staff = $this->staffQuery()->get(['id', 'name', 'employee_no']);
        $attendances = StaffAttendance::query()->with('staff')->whereDate('attendance_date', $date)->orderBy('staff_id')->get();
        $rosters = DutyRoster::query()->with(['staff', 'shift'])->whereDate('roster_date', $date)->get();
        $shifts = Shift::query()->where('is_active', true)->orderBy('name')->get();

        return view('hr.attendance', compact('date', 'staff', 'attendances', 'rosters', 'shifts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureBranchContext();
        $data = $request->validate([
            'staff_id' => ['required', 'integer'],
            'attendance_date' => ['required', 'date'],
            'status' => ['required', 'in:present,absent,late,half_day,leave'],
            'check_in' => ['nullable'],
            'check_out' => ['nullable'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $this->resolveStaff((int) $data['staff_id']);
        $data['source'] = 'manual';
        $this->service->mark($data);

        return back()->with('status', 'Attendance marked.');
    }

    public function qrCheckIn(Request $request): RedirectResponse
    {
        $this->ensureBranchContext();
        $data = $request->validate([
            'employee_no' => ['required', 'string'],
            'attendance_date' => ['nullable', 'date'],
        ]);
        $this->service->qrCheckIn($data['employee_no'], $data['attendance_date'] ?? null);

        return back()->with('status', 'QR check-in recorded.');
    }

    public function storeRoster(Request $request): RedirectResponse
    {
        $this->ensureBranchContext();
        $data = $request->validate([
            'staff_id' => ['required', 'integer'],
            'shift_id' => ['nullable', 'integer'],
            'roster_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $staff = $this->resolveStaff((int) $data['staff_id']);
        $shiftId = $this->resolveShiftId(isset($data['shift_id']) ? (int) $data['shift_id'] : null);

        DutyRoster::updateOrCreate(
            ['staff_id' => $staff->id, 'roster_date' => $data['roster_date']],
            [
                'shift_id' => $shiftId,
                'note' => $data['note'] ?? null,
                'created_by' => $request->user()->id,
                'branch_id' => $this->branchContext->id(),
            ]
        );

        return back()->with('status', 'Roster saved.');
    }

    private function ensureBranchContext(): void
    {
        if (! $this->branchContext->id() && $this->branchContext->hasAnyActiveBranches()) {
            abort(403);
        }
    }

    private function staffQuery()
    {
        $query = Staff::query()->where('is_active', true);
        $branchId = $this->branchContext->id();
        if ($branchId) {
            $query->where('branch_id', $branchId);
        } elseif ($this->branchContext->hasAnyActiveBranches()) {
            $query->whereRaw('1 = 0');
        }

        return $query->orderBy('name');
    }

    private function resolveStaff(int $staffId): Staff
    {
        $staff = $this->staffQuery()->whereKey($staffId)->first();
        abort_unless($staff, 422, 'Selected staff is not available in the active branch.');

        return $staff;
    }

    private function resolveShiftId(?int $shiftId): ?int
    {
        if (! $shiftId) {
            return null;
        }
        $exists = Shift::query()->whereKey($shiftId)->where('is_active', true)->exists();
        abort_unless($exists, 422, 'Selected shift is invalid.');

        return $shiftId;
    }
}
