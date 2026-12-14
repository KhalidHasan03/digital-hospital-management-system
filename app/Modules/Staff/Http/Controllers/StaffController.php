<?php

namespace App\Modules\Staff\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Specialization;
use App\Models\Staff;
use App\Modules\Staff\Http\Requests\StoreStaffRequest;
use App\Modules\Staff\Http\Requests\UpdateStaffRequest;
use App\Modules\Staff\Services\StaffService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class StaffController extends Controller
{
    public function __construct(private readonly StaffService $service) {}

    public function index(): View
    {
        $staff = Staff::query()->with(['user.roles', 'department', 'designation', 'specialization'])->latest()->paginate(15);

        return view('staff.index', compact('staff'));
    }

    public function create(): View
    {
        return view('staff.create', $this->formData());
    }

    public function store(StoreStaffRequest $request): RedirectResponse
    {
        $staff = $this->service->create($request->validated());

        return redirect()->route('staff.show', $staff)->with('status', 'Staff created.');
    }

    public function show(Staff $staff): View
    {
        $staff->load(['user.roles', 'department', 'designation', 'specialization']);

        return view('staff.show', compact('staff'));
    }

    public function edit(Staff $staff): View
    {
        $staff->load('user.roles');

        return view('staff.edit', array_merge($this->formData(), compact('staff')));
    }

    public function update(UpdateStaffRequest $request, Staff $staff): RedirectResponse
    {
        $this->service->update($staff, $request->validated());

        return redirect()->route('staff.show', $staff)->with('status', 'Staff updated.');
    }

    public function destroy(Staff $staff): RedirectResponse
    {
        $staff->user?->delete();
        $staff->delete();

        return redirect()->route('staff.index')->with('status', 'Staff deleted.');
    }

    private function formData(): array
    {
        return [
            'departments' => Department::orderBy('name')->get(),
            'designations' => Designation::orderBy('name')->get(),
            'specializations' => Specialization::orderBy('name')->get(),
            'roles' => Role::query()->where('guard_name', 'staff')->orderBy('name')->get(),
        ];
    }
}
