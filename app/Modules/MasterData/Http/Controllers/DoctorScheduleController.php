<?php

namespace App\Modules\MasterData\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\DoctorSchedule;
use App\Models\Shift;
use App\Models\Staff;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DoctorScheduleController extends Controller
{
    public function __construct(private readonly BranchContext $branchContext) {}

    public function index(): View
    {
        $this->authorize('viewAny', DoctorSchedule::class);

        $schedules = DoctorSchedule::query()->with(['doctor', 'shift'])->orderBy('doctor_id')->orderBy('weekday')->paginate(30);
        $doctors = $this->doctorQuery()->orderBy('name')->get();
        $shifts = Shift::query()->where('is_active', true)->orderBy('name')->get();

        return view('masters.doctor-schedules', compact('schedules', 'doctors', 'shifts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', DoctorSchedule::class);

        $data = $request->validate([
            'doctor_id' => ['required', 'exists:staff,id'],
            'weekday' => ['required', 'integer', 'min:0', 'max:6'],
            'shift_id' => ['required', 'exists:shifts,id'],
            'slot_minutes' => ['required', 'integer', 'min:5', 'max:120'],
            'max_patients' => ['required', 'integer', 'min:1', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['branch_id'] = $this->branchContext->id();

        $doctor = Staff::query()->findOrFail($data['doctor_id']);
        $branchId = $this->branchContext->id();
        if ($branchId && $doctor->branch_id && (int) $doctor->branch_id !== (int) $branchId) {
            return back()->withErrors(['doctor_id' => 'Selected doctor does not belong to the active branch.']);
        }

        $existing = DoctorSchedule::query()->withoutBranchScope()
            ->where('doctor_id', $data['doctor_id'])
            ->where('weekday', $data['weekday'])
            ->where('shift_id', $data['shift_id'])
            ->first();

        if ($existing) {
            if ($branchId && $existing->branch_id && (int) $existing->branch_id !== (int) $branchId) {
                return back()->withErrors(['doctor_id' => 'This schedule already exists in another branch.']);
            }
            $existing->update($data);
        } else {
            DoctorSchedule::create($data);
        }

        return back()->with('status', 'Schedule saved.');
    }

    public function destroy(DoctorSchedule $schedule): RedirectResponse
    {
        $this->authorize('delete', $schedule);

        $schedule->delete();

        return back()->with('status', 'Schedule deleted.');
    }

    private function doctorQuery()
    {
        $query = Staff::query()->where('is_doctor', true)->where('is_active', true);
        $branchId = $this->branchContext->id();

        if ($branchId) {
            $query->where(function ($q) use ($branchId) {
                $q->where('branch_id', $branchId)->orWhereNull('branch_id');
            });
        }

        return $query;
    }
}
