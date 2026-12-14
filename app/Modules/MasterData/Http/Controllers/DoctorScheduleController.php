<?php

namespace App\Modules\MasterData\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\DoctorSchedule;
use App\Models\Shift;
use App\Models\Staff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DoctorScheduleController extends Controller
{
    public function index(): View
    {
        $schedules = DoctorSchedule::query()->with(['doctor', 'shift'])->orderBy('doctor_id')->orderBy('weekday')->paginate(30);
        $doctors = Staff::query()->where('is_doctor', true)->orderBy('name')->get();
        $shifts = Shift::query()->where('is_active', true)->orderBy('name')->get();

        return view('masters.doctor-schedules', compact('schedules', 'doctors', 'shifts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'doctor_id' => ['required', 'exists:staff,id'],
            'weekday' => ['required', 'integer', 'min:0', 'max:6'],
            'shift_id' => ['required', 'exists:shifts,id'],
            'slot_minutes' => ['required', 'integer', 'min:5', 'max:120'],
            'max_patients' => ['required', 'integer', 'min:1', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        DoctorSchedule::updateOrCreate(
            ['doctor_id' => $data['doctor_id'], 'weekday' => $data['weekday'], 'shift_id' => $data['shift_id']],
            $data
        );

        return back()->with('status', 'Schedule saved.');
    }

    public function destroy(DoctorSchedule $schedule): RedirectResponse
    {
        $schedule->delete();

        return back()->with('status', 'Schedule deleted.');
    }
}
